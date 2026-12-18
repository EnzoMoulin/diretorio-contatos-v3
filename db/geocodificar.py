#!/usr/bin/env python3
"""Geocodifica os 73 locais do seed (72 fóruns e a Sede) e grava CSV fora do git.

A coordenada é dado derivado de endereço público de prédio público: publicável,
mas não versionada. Este script é o que a produz; `db/carregar-geo.py` é o que a
leva ao banco. O CSV fica em `~/Emprego/Projetos/dados/locais-geo.csv`
(gitignored pelo workspace, como todo dado derivado).

A Sede (MUN0000) entra com o endereço oficial do Palácio da Justiça — Rua
Desembargador Homero Mafra, 60, Enseada do Suá, Vitória/ES, CEP 29050-906 —, e
não com o placeholder `Av. Exemplo…` do seed congelado do v2. O mesmo par
endereço/CEP está em `db/carregar-seed.py` e em `DiretorioSeeder`.

Método, em cascata — o primeiro candidato **dentro do município da comarca** vence:

  1. **Nominatim pelo endereço limpo**, com até 5 resultados; o primeiro dentro do
     município. `house`/`building`/`road`/`amenity` → `endereco`; bairro → `cep`;
     cidade → `municipio`. O endereço oficial vem antes do nome: o prédio do fórum
     pode ter mudado e o nó antigo do OSM (com o nome certo) continua no lugar
     velho — os pinos do Fórum Criminal de Vitória e de Águia Branca são os casos.
  2. **Photon pelo endereço limpo** — cobre o que o Nominatim não acha, inclusive
     o prédio marcado como `courthouse` no OSM.
  3. **Rua sem número** (tira `s/nº`, `nº`, `Ed.`, `1º andar` e o número do imóvel)
     no Nominatim e no Photon: quando o número não existe no OSM, o pino cai na
     rua certa em vez de no centro da cidade.
  4. **Photon só pelo logradouro** (logradouro + cidade/UF, sem praça/bairro): filtra
     `street`/`highway`, então um prédio vizinho (ex.: CRAS) não vira o fórum; é o
     que resolve a rua de Águia Branca mesmo com a grafia do seed diferente do OSM.
  5. **Photon pelo nome do fórum** (`Fórum …`, comarca, ES). Muitos fóruns estão
     mapeados no OSM como `amenity=courthouse`; quando o nome bate (ou o resultado
     é um prédio na mesma cidade), o pino cai no prédio — só depois do endereço.
  6. **CEP na BrasilAPI** (`cep/v2`): na prática devolve o centro do município —
     por isso `municipio`. É o piso, não o alvo.

`--melhorar` reconsulta só o que ainda não é `endereco` (e o que falta) e só
substitui quando a precisão melhora; `--refazer` reconsulta os 72 e troca o
resultado, mas nunca descarta uma linha existente se a consulta falhar. O CSV é
a memória do processo; rodar de novo sem flags só consulta o que falta.
`--chaves FOR0002,FOR0068` refaz só essas linhas, mesmo que já sejam `endereco`
ou `manual` — para corrigir um pino pontual sem tocar nos outros 70.

A validação usa a malha municipal do IBGE (`apps/web/resources/malha/
uf32-municipios.geojson`, a mesma do mapa): ponto fora do município da comarca é
descartado, com 0,012° (~1,3 km) de tolerância para a simplificação da malha.

Uso:
    python3 db/geocodificar.py                     # completa o que falta
    python3 db/geocodificar.py --melhorar          # reconsulta o que não é endereco
    python3 db/geocodificar.py --refazer           # refaz os 73
    python3 db/geocodificar.py --chaves FOR0002,FOR0068   # refaz só essas linhas
    python3 db/geocodificar.py --limite 5          # ensaio
    python3 db/geocodificar.py --saida /tmp/x.csv

Só stdlib. Uma consulta por segundo em cada serviço, como pede a política deles.
"""
from __future__ import annotations

import argparse
import csv
import json
import math
import os
import re
import sys
import time
import unicodedata
import urllib.error
import urllib.parse
import urllib.request
from datetime import date

RAIZ = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
SEED_PADRAO = os.path.join(RAIZ, '..', 'diretorio-contatos-v2', 'seed_mascarado.json')
MALHA_PADRAO = os.path.join(RAIZ, 'apps', 'web', 'resources', 'malha', 'uf32-municipios.geojson')
SEDE_CHAVE = 'MUN0000'
SEDE_ENDERECO = 'Rua Desembargador Homero Mafra, 60 - Enseada do Suá, Vitória/ES'
SEDE_CEP = '29050-906'
SEDE_IBGE = '3205309'  # Vitória, para validar o ponto dentro do município
SAIDA_PADRAO = os.path.expanduser('~/Emprego/Projetos/dados/locais-geo.csv')

CABECALHO = ['chave', 'nome', 'comarca', 'cep', 'lat', 'lon', 'precisao', 'fonte', 'obtido_em']
FONTE_CEP = 'brasilapi/cep/v2'
FONTE_NOMINATIM = 'nominatim/endereco'
FONTE_PHOTON = 'photon/endereco'
FONTE_PHOTON_RUA = 'photon/rua'
FONTE_PHOTON_NOME = 'photon/nome'
INTERVALO = 1.1          # 1 req/s com folga
TIMEOUT = 15.0
UA = 'diretorio-contatos-v3/1.0 (geocodificacao unica de endereco publico)'
TOLERANCIA_GRAUS = 0.012
RANK = {'manual': 4, 'endereco': 3, 'cep': 2, 'municipio': 1}

# O que o Nominatim diz que achou vira o rótulo da precisão. Sem tipo conhecido,
# `municipio`: é melhor subdeclarar precisão do que vender rua onde é cidade.
PRECISAO_POR_TIPO = {
    'house': 'endereco', 'building': 'endereco', 'road': 'endereco',
    'pedestrian': 'endereco', 'residential': 'endereco', 'amenity': 'endereco',
    'office': 'endereco', 'shop': 'endereco',
    'suburb': 'cep', 'neighbourhood': 'cep', 'quarter': 'cep', 'postcode': 'cep',
    'city': 'municipio', 'town': 'municipio', 'village': 'municipio', 'municipality': 'municipio',
}


def digitos(txt: str | None) -> str:
    """Só os dígitos do CEP; vazio quando não há oito."""
    d = re.sub(r'\D', '', txt or '')
    return d if len(d) == 8 else ''


def normalizar(txt: str | None) -> str:
    """Minúsculas, sem acento e sem pontuação — para comparar nomes."""
    t = unicodedata.normalize('NFKD', txt or '').encode('ascii', 'ignore').decode('ascii')
    t = re.sub(r'[^a-z0-9]+', ' ', t.lower())
    return re.sub(r'\s+', ' ', t).strip()


def pegar(url: str, timeout: float = TIMEOUT) -> dict | None:
    req = urllib.request.Request(url, headers={'User-Agent': UA, 'Accept': 'application/json'})
    try:
        with urllib.request.urlopen(req, timeout=timeout) as r:
            return json.loads(r.read().decode('utf-8'))
    except (urllib.error.HTTPError, urllib.error.URLError, TimeoutError, json.JSONDecodeError, OSError) as exc:
        print(f'    ! {type(exc).__name__}: {exc}', file=sys.stderr)
        return None


# --------------------------------------------------------------------- malha
class Malha:
    """Polígonos dos municípios por código IBGE (point-in-polygon, com folga)."""

    def __init__(self, caminho: str = MALHA_PADRAO):
        self.por_ibge: dict[str, list] = {}
        try:
            g = json.load(open(caminho, encoding='utf-8'))
        except (OSError, json.JSONDecodeError) as exc:
            print(f'! malha indisponível ({exc}); validação por município desligada', file=sys.stderr)
            return
        for f in g.get('features', []):
            geom = f.get('geometry') or {}
            cod = str((f.get('properties') or {}).get('codarea') or '')
            if not cod:
                continue
            if geom.get('type') == 'Polygon':
                polys = [geom.get('coordinates') or []]
            elif geom.get('type') == 'MultiPolygon':
                polys = geom.get('coordinates') or []
            else:
                continue
            self.por_ibge.setdefault(cod, []).extend(polys)

    @staticmethod
    def _em_anel(x: float, y: float, anel: list) -> bool:
        dentro = False
        j = len(anel) - 1
        for i in range(len(anel)):
            xi, yi = anel[i][0], anel[i][1]
            xj, yj = anel[j][0], anel[j][1]
            if ((yi > y) != (yj > y)) and (x < (xj - xi) * (y - yi) / (yj - yi) + xi):
                dentro = not dentro
            j = i
        return dentro

    @staticmethod
    def _dist_seg(x: float, y: float, ax: float, ay: float, bx: float, by: float) -> float:
        dx, dy = bx - ax, by - ay
        if dx == 0 and dy == 0:
            return math.hypot(x - ax, y - ay)
        t = max(0.0, min(1.0, ((x - ax) * dx + (y - ay) * dy) / (dx * dx + dy * dy)))
        return math.hypot(x - (ax + t * dx), y - (ay + t * dy))

    def _perto_do_anel(self, x: float, y: float, anel: list, tol: float) -> bool:
        for i in range(len(anel) - 1):
            if self._dist_seg(x, y, anel[i][0], anel[i][1], anel[i + 1][0], anel[i + 1][1]) <= tol:
                return True
        return False

    def _em_poligono(self, x: float, y: float, aneis: list) -> bool:
        if not aneis or not self._em_anel(x, y, aneis[0]):
            return False
        return not any(self._em_anel(x, y, buraco) for buraco in aneis[1:])

    def contem(self, ibge: str, lat: float, lon: float) -> bool:
        if not ibge or ibge not in self.por_ibge:
            return True          # sem malha para o município: não bloqueia
        for aneis in self.por_ibge[ibge]:
            if self._em_poligono(lon, lat, aneis):
                return True
            if (aneis and self._perto_do_anel(lon, lat, aneis[0], TOLERANCIA_GRAUS)
                    and not any(self._em_anel(lon, lat, b) for b in aneis[1:])):
                return True
        return False


# --------------------------------------------------------------- consultas
def por_cep(cep: str) -> tuple[float, float, str, str, str] | None:
    """BrasilAPI: na prática, o centro do município — por isso `municipio`."""
    d = pegar(f'https://brasilapi.com.br/api/cep/v2/{cep}')
    loc = (d or {}).get('location') or {}
    c = loc.get('coordinates') or {}
    try:
        return float(c['latitude']), float(c['longitude']), 'municipio', FONTE_CEP, f'CEP {cep}'
    except (KeyError, TypeError, ValueError):
        return None


def limpar(endereco: str) -> str:
    """Endereço para consulta: tira `s/nº`, `nº`, troca travessão por vírgula, normaliza."""
    t = endereco or ''
    t = re.sub(r'\bs\s*/\s*n(?:[º°o]\.?)?', ' ', t, flags=re.I)
    t = re.sub(r'\bn[º°]\.?\s*', ' ', t, flags=re.I)
    t = t.replace('–', ',').replace('—', ',')
    t = re.sub(r'\s+-\s+', ', ', t)
    t = re.sub(r'\s*/\s*', '/', t)
    t = re.sub(r'\s*,\s*', ', ', t)
    t = re.sub(r'\s+', ' ', t).strip(' ,')
    if 'brasil' not in t.lower():
        t += ', Brasil'
    return t


def so_rua(endereco: str) -> str:
    """Tira número, `Ed.`, andar e sala: sobra rua + bairro + cidade para o fallback."""
    partes = [p.strip() for p in limpar(endereco).split(',')]
    saida = []
    for i, p in enumerate(partes):
        if i == 0:
            saida.append(re.sub(r'\s*[-–]\s*\d+.*$', '', p))
            continue
        if p.lower() == 'brasil':
            saida.append(p)
            continue
        if re.search(r'\d', p) and not re.search(r'/\s*[a-z]{2}$', p, re.I):
            continue
        if re.search(r'\b(andar|sala|conjunto|bloco|loja|ed\.?|edificio|edi[fí]cio|pavimento|torre)\b', p, flags=re.I):
            continue
        saida.append(p)
    return ', '.join(x for x in saida if x)


def nominatim(q: str, ibge: str, malha: Malha) -> tuple[float, float, str, str, str] | None:
    url = 'https://nominatim.openstreetmap.org/search?' + urllib.parse.urlencode({
        'q': q, 'format': 'jsonv2', 'limit': 5, 'countrycodes': 'br', 'addressdetails': 1,
    })
    d = pegar(url)
    if not d:
        return None
    for r in d:
        try:
            lat, lon = float(r['lat']), float(r['lon'])
        except (KeyError, TypeError, ValueError):
            continue
        if not malha.contem(ibge, lat, lon):
            continue
        tipo = (r.get('addresstype') or r.get('type') or '').lower()
        return lat, lon, PRECISAO_POR_TIPO.get(tipo, 'municipio'), FONTE_NOMINATIM, tipo
    return None


def photon(q: str, ibge: str, malha: Malha) -> list[dict]:
    url = 'https://photon.komoot.io/api/?' + urllib.parse.urlencode({'q': q, 'limit': 5})
    d = pegar(url)
    out = []
    for f in (d or {}).get('features', []) or []:
        try:
            lon, lat = f['geometry']['coordinates'][0], f['geometry']['coordinates'][1]
            lat, lon = float(lat), float(lon)
        except (KeyError, TypeError, ValueError, IndexError):
            continue
        if malha.contem(ibge, lat, lon):
            out.append({'lat': lat, 'lon': lon, 'props': f.get('properties') or {}})
    return out


TOKENS_GENERICOS = {'de', 'da', 'do', 'das', 'dos', 'e', 'em', 'para', 'com', 'forum', 'foro'}


def _tokens(txt: str) -> set[str]:
    return {t for t in normalizar(txt).split() if t not in TOKENS_GENERICOS and len(t) > 1}


def nome_bate(nome_seed: str, props: dict) -> bool:
    """O resultado do Photon é o mesmo fórum? Nome inteiro, ou prédio `courthouse` com tokens em comum."""
    a = normalizar(nome_seed)
    b = normalizar(props.get('name') or '')
    if len(b) < 6 or not a:
        return False
    if a in b or b in a:
        return True
    if props.get('osm_key') == 'amenity' and props.get('osm_value') == 'courthouse':
        ta, tb = _tokens(a), _tokens(b)
        if not ta or not tb:
            return False
        inter = len(ta & tb)
        return inter >= 2 and inter / len(ta | tb) >= 0.5
    return False


def photon_nome(local: dict, malha: Malha) -> tuple[float, float, str, str, str] | None:
    q = f"{local['nome']}, {local['comarca']}, Espírito Santo, Brasil"
    for r in photon(q, local['ibge'], malha):
        p = r['props']
        if nome_bate(local['nome'], p):
            return r['lat'], r['lon'], 'endereco', FONTE_PHOTON_NOME, (p.get('name') or '')
    return None


def precisao_photon(props: dict) -> str:
    tipo = (props.get('type') or '').lower()
    if tipo in ('house', 'building', 'street', 'interpolation'):
        return 'endereco'
    if props.get('osm_key') == 'highway':
        return 'endereco'
    if props.get('osm_key') == 'amenity' and props.get('osm_value') == 'courthouse':
        return 'endereco'
    if tipo in ('locality', 'district'):
        return 'cep'
    return 'municipio'


def photon_endereco(q: str, ibge: str, malha: Malha) -> tuple[float, float, str, str, str] | None:
    for r in photon(q, ibge, malha):
        p = r['props']
        return r['lat'], r['lon'], precisao_photon(p), FONTE_PHOTON, (p.get('name') or '')
    return None


def rua_simples(endereco: str, comarca: str) -> str:
    """Só o logradouro + cidade/ES + Brasil: sem bairro, praça, número ou complemento."""
    partes = [p.strip() for p in limpar(endereco).split(',') if p.strip()]
    if not partes:
        return ''
    rua = re.sub(r'\s*[-–]\s*\d+.*$', '', partes[0]).strip()
    cidade = next((p for p in reversed(partes[1:]) if re.search(r'/\s*[A-Za-z]{2}$', p)), '')
    if not cidade and comarca:
        cidade = f'{comarca}/ES'
    return ', '.join(x for x in (rua, cidade, 'Brasil') if x)


def photon_rua(q: str, ibge: str, malha: Malha) -> tuple[float, float, str, str, str] | None:
    """Só resultado de logradouro: evita que um prédio ao lado (ex.: CRAS) vire o fórum."""
    for r in photon(q, ibge, malha):
        p = r['props']
        if (p.get('type') or '').lower() == 'street' or p.get('osm_key') == 'highway':
            return r['lat'], r['lon'], 'endereco', FONTE_PHOTON_RUA, (p.get('name') or p.get('street') or '')
    return None


# ------------------------------------------------------------------ catálogo
def locais_do_seed(seed: dict) -> list[dict]:
    """Os 73 locais: os 72 fóruns e a Sede, com a comarca e o IBGE do município."""
    comarcas = {c['id']: c for c in seed.get('comarcas', [])}
    out = []
    for f in seed.get('foruns', []):
        c = comarcas.get(f.get('comarca_id'), {})
        out.append({
            'chave': f['id'], 'nome': f['nome'], 'comarca': c.get('nome', ''),
            'ibge': str(c.get('ibge') or ''),
            'cep': f.get('cep', ''), 'endereco': f.get('end', ''),
        })
    sede = next((c for c in seed.get('comarcas', []) if c.get('id') == SEDE_CHAVE), None)
    if sede:
        out.append({
            'chave': SEDE_CHAVE, 'nome': sede['nome'], 'comarca': 'Vitória',
            'ibge': SEDE_IBGE, 'cep': SEDE_CEP, 'endereco': SEDE_ENDERECO,
        })
    return sorted(out, key=lambda x: x['chave'])


def melhor_candidato(cands: list[tuple[float, float, str, str, str]]) -> tuple[float, float, str, str, str] | None:
    if not cands:
        return None
    return max(cands, key=lambda c: RANK.get(c[2], 0))


def geocodificar(local: dict, malha: Malha) -> tuple[float, float, str, str, str] | None:
    """Cascata: endereço (Nominatim, Photon, rua, rua sem número) → nome → CEP."""
    cands: list[tuple] = []

    def relatar(rotulo: str, p: tuple | None) -> None:
        if p:
            detalhe = p[4] if len(p) > 4 else ''
            print(f'    {rotulo}: {p[2]} · {p[3]} ({str(detalhe)[:48]})')
        else:
            print(f'    {rotulo}: nada dentro do município')

    # O endereço oficial vem antes do nome: o prédio do fórum pode ter mudado e
    # o nó antigo do OSM (com o nome certo) continua lá, apontando para o
    # endereço velho. Endereço que resolve manda; nome é fallback.
    if local['endereco']:
        end = limpar(local['endereco'])

        p = nominatim(end, local['ibge'], malha)
        relatar('nominatim endereço', p)
        if p:
            cands.append(p)
            if p[2] == 'endereco':
                return p
        time.sleep(INTERVALO)

        p = photon_endereco(end, local['ibge'], malha)
        relatar('photon endereço', p)
        if p:
            cands.append(p)
            if p[2] == 'endereco':
                return p
        time.sleep(INTERVALO)

        rua = so_rua(local['endereco'])
        if rua and rua != end:
            p = nominatim(rua, local['ibge'], malha)
            relatar('nominatim rua', p)
            if p:
                cands.append(p)
                if p[2] == 'endereco':
                    return p
            time.sleep(INTERVALO)

            p = photon_endereco(rua, local['ibge'], malha)
            relatar('photon rua', p)
            if p:
                cands.append(p)
                if p[2] == 'endereco':
                    return p
            time.sleep(INTERVALO)

        rua_fina = rua_simples(local['endereco'], local['comarca'])
        if rua_fina and rua_fina != rua:
            p = photon_rua(rua_fina, local['ibge'], malha)
            relatar('photon rua simples', p)
            if p:
                cands.append(p)
                if p[2] == 'endereco':
                    return p
            time.sleep(INTERVALO)

    p = photon_nome(local, malha)
    relatar('photon nome', p)
    if p:
        cands.append(p)
        if p[2] == 'endereco':
            return p
    time.sleep(INTERVALO)

    cep = digitos(local['cep'])
    if cep and not cands:
        p = por_cep(cep)
        if p and malha.contem(local['ibge'], p[0], p[1]):
            relatar('CEP', p)
            cands.append(p)
        time.sleep(INTERVALO)

    return melhor_candidato(cands)


# ----------------------------------------------------------------------- CSV
def ler_csv(caminho: str) -> dict[str, dict]:
    if not os.path.exists(caminho):
        return {}
    with open(caminho, newline='', encoding='utf-8') as f:
        return {linha['chave']: linha for linha in csv.DictReader(f)}


def gravar_csv(caminho: str, linhas: dict[str, dict]) -> None:
    os.makedirs(os.path.dirname(caminho), exist_ok=True)
    with open(caminho, 'w', newline='', encoding='utf-8') as f:
        w = csv.DictWriter(f, fieldnames=CABECALHO)
        w.writeheader()
        for chave in sorted(linhas):
            w.writerow({k: linhas[chave].get(k, '') for k in CABECALHO})


def main() -> int:
    p = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    p.add_argument('--seed', default=SEED_PADRAO)
    p.add_argument('--malha', default=MALHA_PADRAO)
    p.add_argument('--saida', default=SAIDA_PADRAO)
    p.add_argument('--limite', type=int, default=0, help='consulta no máximo N locais (ensaio)')
    p.add_argument('--refazer', action='store_true', help='ignora o CSV e refaz os 73')
    p.add_argument('--melhorar', action='store_true', help='reconsulta o que ainda não é endereco')
    p.add_argument('--chaves', default='', help='refaz só estas chaves (separadas por vírgula), mesmo endereco/manual')
    args = p.parse_args()

    seed = json.load(open(args.seed, encoding='utf-8'))
    locais = locais_do_seed(seed)
    malha = Malha(args.malha)
    feitos = {} if args.refazer else ler_csv(args.saida)
    alvos = {c.strip().upper() for c in args.chaves.split(',') if c.strip()} or None
    vistos: set[str] = set()
    if not malha.por_ibge:
        print('! malha vazia: nenhum ponto será validado pelo município', file=sys.stderr)

    if not args.refazer and feitos:
        alvo = sum(1 for l in locais if l['chave'] in feitos and args.melhorar and feitos[l['chave']]['precisao'] not in ('endereco', 'manual'))
        print(f'CSV existente: {len(feitos)} coordenada(s)'
              + (f' — {alvo} a melhorar' if alvo else ' — só o que falta será consultado'))

    pendentes, novos, melhorados, consultados = [], 0, 0, 0
    for i, local in enumerate(locais, 1):
        atual = feitos.get(local['chave'])
        if alvos is not None:
            if local['chave'] not in alvos:
                continue
            vistos.add(local['chave'])
        elif not args.refazer and atual:
            if not (args.melhorar and atual.get('precisao') not in ('endereco', 'manual')):
                continue
        if args.limite and consultados >= args.limite:
            break

        print(f'[{i}/{len(locais)}] {local["chave"]} · {local["nome"]}')
        ponto = geocodificar(local, malha)
        consultados += 1

        if ponto is None:
            if atual is None:
                pendentes.append(local['chave'])
            else:
                print('    mantida a linha existente')
            continue

        lat, lon, precisao, fonte, _detalhe = ponto
        if atual is not None and not args.refazer and alvos is None:
            if RANK.get(precisao, 0) <= RANK.get(atual.get('precisao', ''), 0):
                print(f'    sem ganho ({precisao} ≤ {atual.get("precisao")}); mantida')
                continue
            melhorados += 1
        else:
            novos += 1
        feitos[local['chave']] = {
            **local, 'lat': f'{lat:.6f}', 'lon': f'{lon:.6f}',
            'precisao': precisao, 'fonte': fonte, 'obtido_em': date.today().isoformat(),
        }
        gravar_csv(args.saida, feitos)   # não perder o trabalho se cair

    gravar_csv(args.saida, feitos)
    if alvos is not None and (alvos - vistos):
        print(f'! chaves inexistentes: {", ".join(sorted(alvos - vistos))}', file=sys.stderr)
        return 2
    por_precisao, por_fonte = {}, {}
    for linha in feitos.values():
        por_precisao[linha['precisao']] = por_precisao.get(linha['precisao'], 0) + 1
        por_fonte[linha['fonte']] = por_fonte.get(linha['fonte'], 0) + 1

    print(f'\nCSV: {args.saida}')
    print(f'  {len(feitos)} de {len(locais)} locais com coordenada'
          f' ({novos} nova(s), {melhorados} melhorada(s) nesta rodada)')
    for k in sorted(por_precisao):
        print(f'  precisão {k}: {por_precisao[k]}')
    for k in sorted(por_fonte):
        print(f'  fonte {k}: {por_fonte[k]}')
    if pendentes:
        print(f'  pendentes ({len(pendentes)}): {", ".join(pendentes)}')
    return 0 if not pendentes else 1


if __name__ == '__main__':
    sys.exit(main())
