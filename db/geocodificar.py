#!/usr/bin/env python3
"""Geocodifica os 73 locais do seed (ideia 01 da #5) e grava CSV fora do git.

A coordenada é dado derivado de endereço público de prédio público: publicável,
mas não versionada. Este script é o que a produz; `db/carregar-geo.py` é o que a
leva ao banco. O CSV fica em `~/Emprego/Projetos/dados/locais-geo.csv`
(gitignored pelo workspace, como todo dado derivado).

Método, na ordem:
  1. Endereço completo → Nominatim (`jsonv2`), que acerta rua/prédio. A precisão
     sai do `addresstype` da resposta: `house`/`road` → `endereco`;
     `suburb`/`neighbourhood`/`postcode` → `cep` (aproximado); `city`/`town`/
     `municipality` → `municipio` (só o centro da cidade).
  2. Endereço sem resultado → CEP na BrasilAPI `cep/v2`. Medido em 11/12/2026:
     ela devolve o **centro do município**, não o centroide do CEP (três CEPs de
     Vitória deram o mesmo ponto), então entra como `municipio`.
  3. Nada encontrado → o local fica fora do CSV e entra no relatório de
     pendentes; a tela sabe viver sem coordenada.

Uma consulta por segundo em cada serviço, como pede a política deles. O CSV é a
memória do processo: rodar de novo só consulta o que falta.

Uso:
    python3 db/geocodificar.py                     # completa o que falta
    python3 db/geocodificar.py --refazer           # ignora o CSV e refaz tudo
    python3 db/geocodificar.py --limite 5          # ensaio
    python3 db/geocodificar.py --saida /tmp/x.csv

Só stdlib. Retomar é seguro: o CSV existente é lido e as chaves já resolvidas
não são consultadas de novo.
"""
from __future__ import annotations

import argparse
import csv
import json
import os
import re
import sys
import time
import urllib.error
import urllib.parse
import urllib.request
from datetime import date

RAIZ = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
SEED_PADRAO = os.path.join(RAIZ, '..', 'diretorio-contatos-v2', 'seed_mascarado.json')
SAIDA_PADRAO = os.path.expanduser('~/Emprego/Projetos/dados/locais-geo.csv')

CABECALHO = ['chave', 'nome', 'comarca', 'cep', 'lat', 'lon', 'precisao', 'fonte', 'obtido_em']
FONTE_CEP = 'brasilapi/cep/v2'
FONTE_ENDERECO = 'nominatim/search'
INTERVALO = 1.1          # 1 req/s com folga, para os dois serviços
UA = 'diretorio-contatos-v3/1.0 (geocodificacao unica de endereco publico)'


def digitos(txt: str | None) -> str:
    """Só os dígitos do CEP; vazio quando não há oito."""
    d = re.sub(r'\D', '', txt or '')
    return d if len(d) == 8 else ''


def pegar(url: str, timeout: float = 8.0) -> dict | None:
    req = urllib.request.Request(url, headers={'User-Agent': UA, 'Accept': 'application/json'})
    try:
        with urllib.request.urlopen(req, timeout=timeout) as r:
            return json.loads(r.read().decode('utf-8'))
    except (urllib.error.HTTPError, urllib.error.URLError, TimeoutError, json.JSONDecodeError) as exc:
        print(f'    ! {type(exc).__name__}: {exc}', file=sys.stderr)
        return None


def por_cep(cep: str) -> tuple[float, float, str] | None:
    """BrasilAPI: na prática, o centro do município — por isso `municipio`."""
    d = pegar(f'https://brasilapi.com.br/api/cep/v2/{cep}')
    loc = (d or {}).get('location') or {}
    c = loc.get('coordinates') or {}
    try:
        return float(c['latitude']), float(c['longitude']), 'municipio'
    except (KeyError, TypeError, ValueError):
        return None


# O que o Nominatim diz que achou vira o rótulo da precisão. Sem tipo conhecido,
# `municipio`: é melhor subdeclarar precisão do que vender rua onde é cidade.
PRECISAO_POR_TIPO = {
    'house': 'endereco', 'building': 'endereco', 'road': 'endereco',
    'pedestrian': 'endereco', 'residential': 'endereco', 'amenity': 'endereco',
    'suburb': 'cep', 'neighbourhood': 'cep', 'quarter': 'cep', 'postcode': 'cep',
    'city': 'municipio', 'town': 'municipio', 'village': 'municipio', 'municipality': 'municipio',
}


def limpar(endereco: str) -> str:
    """Tira o que o Nominatim não entende: `nº`, travessão e espaço duplo."""
    txt = re.sub(r'\bn[ºo°]\.?\s*', ' ', endereco or '', flags=re.I)
    txt = txt.replace('–', ',').replace('—', ',')
    return re.sub(r'\s+', ' ', txt).strip(' ,')


def por_endereco(endereco: str) -> tuple[float, float, str] | None:
    """Primeiro resultado do Nominatim para o endereço, com a precisão do tipo."""
    q = urllib.parse.urlencode({'q': limpar(endereco), 'format': 'jsonv2',
                                'limit': 1, 'countrycodes': 'br', 'addressdetails': 1})
    d = pegar(f'https://nominatim.openstreetmap.org/search?{q}')
    if not d:
        return None
    try:
        tipo = (d[0].get('addresstype') or d[0].get('type') or '').lower()
        return float(d[0]['lat']), float(d[0]['lon']), PRECISAO_POR_TIPO.get(tipo, 'municipio')
    except (IndexError, KeyError, TypeError, ValueError):
        return None


def locais_do_seed(seed: dict) -> list[dict]:
    """Sede (MUN0000) + os 72 fóruns, com a comarca de cada um."""
    nomes = {c['id']: c['nome'] for c in seed.get('comarcas', [])}
    out = []
    for c in seed.get('comarcas', []):
        if c['id'] == 'MUN0000':          # a Sede é local, não comarca
            out.append({'chave': c['id'], 'nome': c['nome'], 'comarca': '',
                        'cep': c.get('cep', ''), 'endereco': c.get('end', '')})
    for f in seed.get('foruns', []):
        out.append({'chave': f['id'], 'nome': f['nome'], 'comarca': nomes.get(f.get('comarca_id'), ''),
                    'cep': f.get('cep', ''), 'endereco': f.get('end', '')})
    return sorted(out, key=lambda x: x['chave'])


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
    p.add_argument('--saida', default=SAIDA_PADRAO)
    p.add_argument('--limite', type=int, default=0, help='consulta no máximo N locais (ensaio)')
    p.add_argument('--refazer', action='store_true', help='ignora o CSV e refaz tudo')
    args = p.parse_args()

    seed = json.load(open(args.seed, encoding='utf-8'))
    locais = locais_do_seed(seed)
    feitos = {} if args.refazer else ler_csv(args.saida)

    if not args.refazer and feitos:
        print(f'CSV existente: {len(feitos)} coordenada(s) — só o que falta será consultado')

    pendentes, novos, consultas = [], 0, 0
    for i, local in enumerate(locais, 1):
        if local['chave'] in feitos:
            continue
        if args.limite and consultas >= args.limite:
            break

        cep = digitos(local['cep'])
        ponto = None
        if local['endereco']:
            print(f'[{i}/{len(locais)}] {local["chave"]} · endereço')
            ponto = por_endereco(local['endereco'])
            consultas += 1
            time.sleep(INTERVALO)
        if ponto is None and cep:
            print(f'[{i}/{len(locais)}] {local["chave"]} · CEP {cep} (centro do município)')
            ponto = por_cep(cep)
            consultas += 1
            time.sleep(INTERVALO)
        if ponto is None:
            pendentes.append(local['chave'])
            continue

        lat, lon, precisao = ponto
        feitos[local['chave']] = {
            **local, 'lat': f'{lat:.6f}', 'lon': f'{lon:.6f}',
            'precisao': precisao,
            'fonte': FONTE_ENDERECO if precisao != 'municipio' or cep == '' else FONTE_CEP,
            'obtido_em': date.today().isoformat(),
        }
        novos += 1
        if novos % 10 == 0:
            gravar_csv(args.saida, feitos)   # não perder o trabalho se cair

    gravar_csv(args.saida, feitos)
    por_precisao = {}
    for linha in feitos.values():
        por_precisao[linha['precisao']] = por_precisao.get(linha['precisao'], 0) + 1

    print(f'\nCSV: {args.saida}')
    print(f'  {len(feitos)} de {len(locais)} locais com coordenada ({novos} nova(s) nesta rodada)')
    for k in sorted(por_precisao):
        print(f'  {k}: {por_precisao[k]}')
    if pendentes:
        print(f'  pendentes ({len(pendentes)}): {", ".join(pendentes)}')
    return 0 if not pendentes else 1


if __name__ == '__main__':
    sys.exit(main())
