#!/usr/bin/env python3
"""Gera uma base sintética determinística, em escala N, no formato do seed do v2.

Uso:
    python3 db/gerar-base-sintetica.py --escala 10 --out seed_10x.json

A escala 1 reproduz as contagens do seed mascarado do v2: 69 comarcas (+ a Sede),
72 fóruns, 856 nós, 1.802 contatos e 11 telefones úteis. A escala 10 dá 690
comarcas, 720 fóruns, 8.560 nós, 18.020 contatos e 110 úteis. Os nomes de
comarca são municípios do Espírito Santo (lista pública); o resto é rótulo
institucional inventado e valores mascarados com X. Nada é copiado do seed real:
o `random.Random(--seed)` sorteia as escolhas, então a mesma semente gera o
mesmo arquivo (confira com `sha256sum`).

A saída entra pelo carregador de sempre, sem mudança no banco:
    python3 db/carregar-seed.py seed_10x.json | psql "$DATABASE_URL" -v ON_ERROR_STOP=1 -q

O teto de 11 vem das chaves: `UNI####` tem 4 dígitos (856 × escala < 10.000).
"""
from __future__ import annotations

import argparse
import json
import random
import sys

MUNICIPIOS = [
    "Afonso Cláudio", "Água Doce do Norte", "Águia Branca", "Alegre",
    "Alfredo Chaves", "Alto Rio Novo", "Anchieta", "Apiacá", "Aracruz",
    "Atílio Vivácqua", "Baixo Guandu", "Barra de São Francisco",
    "Boa Esperança", "Bom Jesus do Norte", "Brejetuba",
    "Cachoeiro de Itapemirim", "Cariacica", "Castelo", "Colatina",
    "Conceição da Barra", "Conceição do Castelo", "Divino de São Lourenço",
    "Domingos Martins", "Dores do Rio Preto", "Ecoporanga", "Fundão",
    "Governador Lindenberg", "Guaçuí", "Guarapari", "Ibatiba", "Ibiraçu",
    "Ibitirama", "Iconha", "Irupi", "Itaguaçu", "Itapemirim", "Itarana",
    "Iúna", "Jaguaré", "Jerônimo Monteiro", "João Neiva", "Laranja da Terra",
    "Linhares", "Mantenópolis", "Marataízes", "Marechal Floriano",
    "Marilândia", "Mimoso do Sul", "Montanha", "Mucurici", "Muniz Freire",
    "Muqui", "Nova Venécia", "Pancas", "Pedro Canário", "Pinheiros", "Piúma",
    "Ponto Belo", "Presidente Kennedy", "Rio Bananal", "Rio Novo do Sul",
    "Santa Leopoldina", "Santa Maria de Jetibá", "Santa Teresa",
    "São Domingos do Norte", "São Gabriel da Palha", "São José do Calçado",
    "São Mateus", "São Roque do Canaã", "Serra", "Sooretama", "Vargem Alta",
    "Venda Nova do Imigrante", "Viana", "Vila Pavão", "Vila Valério",
    "Vila Velha", "Vitória",
]

FORUM_TEMPLATES = [
    "Fórum Cível", "Fórum Criminal", "Fórum da Família", "Fórum do Júri",
    "Fórum da Infância e Juventude", "Fórum de Execuções Penais",
    "Fórum Regional", "Fórum Especializado", "Fórum Cível e Criminal",
    "Fórum de Fazenda Pública",
]
UNIDADE_TEMPLATES = [
    "Vara Cível", "Vara Criminal", "Vara da Família", "Vara do Júri",
    "Secretaria Única", "Protocolo e Distribuição", "Central de Atendimento",
    "Gabinete da Direção", "Ouvidoria", "Assessoria Jurídica", "Cartório",
    "Contadoria",
]
SEDE_TEMPLATES = [
    "Gabinete da Presidência", "Secretaria Geral", "Corregedoria",
    "Assessoria de Planejamento", "Protocolo Geral", "Coordenação de Sistemas",
    "Núcleo de Atendimento",
]
SETOR_TEMPLATES = [
    "Atendimento ao Público", "Balcão de Protocolo", "Arquivo", "Distribuição",
    "Expediente", "Plantão", "Recepção", "Secretaria",
]
DESC_POOL = [
    ("", 46), ("Geral", 5), ("Institucional", 5),
    ("Secretaria de Gestão do Foro", 3), ("Contadoria", 2),
    ("Oficiais de Justiça", 2), ("Cartório", 2), ("Assessoria", 2),
    ("Gabinete", 1), ("Atendimento", 1), ("Plantão", 1), ("Protocolo", 1),
]
UTEIS_NOMES = [
    "Central de ajuda", "Banco (SAC)", "Banco (Ouvidoria)", "Corregedoria",
    "Escola de formação", "Previdência (perícia)", "Sindicato",
    "Ordem dos Advogados", "Defensoria Pública",
]
# Proporção do seed real: 281 dos 1.802 contatos ficam em nós da Sede.
SEDE_NOS = 281 / 1802


def gerar(escala: int, seed: int) -> dict:
    rng = random.Random(seed)
    n_com, n_for = 69 * escala, 72 * escala
    n_nos1, n_nos2 = 244 * escala, 612 * escala
    n_cont, n_local, n_uteis = 1802 * escala, 572 * escala, 11 * escala

    # ---- comarcas: 69 por escala + a Sede (MUN0000, tipo ORGAO) --------------
    comarcas = [{
        "id": "MUN0000", "nome": "Sede Administrativa", "ibge": "",
        "tipo": "ORGAO", "end": "", "cep": "", "email": "", "obs": "",
        "idx": 0, "ordem": 1.0,
    }]
    for i in range(n_com):
        nome = MUNICIPIOS[i % len(MUNICIPIOS)]
        ciclo = i // len(MUNICIPIOS)
        if ciclo:
            nome = f"{nome} ({ciclo + 1})"
        comarcas.append({
            "id": f"MUN{i + 1:04d}", "nome": nome, "ibge": "", "tipo": "",
            "end": "", "cep": "", "email": "", "obs": "",
            "idx": i + 1, "ordem": float(i + 2),
        })

    # ---- fóruns: 72 por escala, nomes distintos dentro da comarca -----------
    foruns = []
    for i in range(n_for):
        c = i % n_com
        ciclo = i // n_com
        cidade = comarcas[c + 1]["nome"]
        foruns.append({
            "id": f"FOR{i + 1:04d}", "nome": FORUM_TEMPLATES[ciclo % len(FORUM_TEMPLATES)],
            "comarca_id": f"MUN{c + 1:04d}",
            "end": f"Rua Projetada {i + 1:03d}, Centro, {cidade}/ES",
            "cep": f"29{(i % 900) + 100:03d}-000", "ordem": float(ciclo + 1),
            "email": f"forum{i + 1:04d}@exemplo.jus.br", "obs": "", "idx": i,
        })

    # ---- nós: 2.440 raízes + 6.120 filhos na escala 10 -----------------------
    # 223 raízes por escala espalhadas nos fóruns; 21 por escala na Sede.
    raizes_por_forum, sobra = divmod(223 * escala, n_for)
    nos, raizes = [], []
    idx = 0
    for i, forum in enumerate(foruns):
        quantos = raizes_por_forum + (1 if i < sobra else 0)
        for k in range(quantos):
            no = {
                "id": f"UNI{idx + 1:04d}", "forum": forum["id"], "pai": "",
                "tipo": "UNIDADE", "nome": f"{UNIDADE_TEMPLATES[k % len(UNIDADE_TEMPLATES)]} {k + 1}",
                "end": "", "cep": "", "obs": "", "sel": True, "ativo": True,
                "ordem": float(k + 1), "comarca": "", "idx": idx,
            }
            nos.append(no)
            raizes.append(no)
            idx += 1
    for k in range(21 * escala):
        no = {
            "id": f"UNI{idx + 1:04d}", "forum": "", "pai": "", "tipo": "UNIDADE",
            "nome": f"{SEDE_TEMPLATES[k % len(SEDE_TEMPLATES)]} {k + 1}",
            "end": "", "cep": "", "obs": "", "sel": True, "ativo": True,
            "ordem": float(k + 1), "comarca": "", "idx": idx,
        }
        nos.append(no)
        raizes.append(no)
        idx += 1
    assert len(raizes) == n_nos1

    extra = n_nos2 - 2 * len(raizes)
    assert extra >= 0
    for r, raiz in enumerate(raizes):
        quantos = 2 + (1 if r < extra else 0)
        for k in range(quantos):
            nos.append({
                "id": f"UNI{idx + 1:04d}", "forum": raiz["forum"],
                "pai": raiz["id"], "tipo": "SETOR",
                "nome": f"{SETOR_TEMPLATES[k % len(SETOR_TEMPLATES)]} {k + 1}",
                "end": "", "cep": "", "obs": "", "sel": False, "ativo": True,
                "ordem": float(k + 1), "comarca": "", "idx": idx,
            })
            idx += 1
    assert len(nos) == n_nos1 + n_nos2

    # ---- contatos: 1.802 por escala ------------------------------------------
    tipos = []
    for tipo, base in (("Telefone", 1019), ("Ramal", 444), ("E-mail", 292), ("WhatsApp", 47)):
        tipos += [tipo] * round(base * escala)
    tipos += ["Telefone"] * (n_cont - len(tipos))  # arredondamento de escalas ímpares
    rng.shuffle(tipos)
    nos_sede = [n["id"] for n in nos if not n["forum"]]
    nos_forum = [n["id"] for n in nos if n["forum"]]
    forum_ids = [f["id"] for f in foruns]
    pesos_desc = [p for _, p in DESC_POOL]
    textos_desc = [t for t, _ in DESC_POOL]

    contatos, ordem, conta = [], {}, {"Telefone": 0, "Ramal": 0, "E-mail": 0, "WhatsApp": 0}
    for i in range(n_cont):
        tipo = tipos[i]
        n = conta[tipo]
        conta[tipo] += 1
        if i < n_local:                       # contato do próprio local (no_id nulo)
            forum, uo = rng.choice(forum_ids), ""
        elif rng.random() < SEDE_NOS:         # contato em nó da Sede
            forum, uo = "", rng.choice(nos_sede)
        else:
            forum, uo = "", rng.choice(nos_forum)
        dono = uo or forum
        ordem[dono] = ordem.get(dono, 0) + 1
        if tipo == "Telefone":
            valor = f"(27) 3{(n % 900) + 100:03d}-XXXX"
        elif tipo == "Ramal":
            valor = f"XXXX{n % 10000:04d}"
        elif tipo == "E-mail":
            valor = f"contato{n + 1:05d}@exemplo.jus.br"
        else:
            valor = f"(27) 9{(n % 9000) + 1000:04d}-XXXX"
        contatos.append({
            "id": f"C{i + 1:06d}", "forum": forum, "tipo": tipo,
            "desc": rng.choices(textos_desc, weights=pesos_desc)[0], "valor": valor,
            "ordem": float(ordem[dono]), "uo": uo, "obs": "", "comarca": "", "idx": i,
        })

    # ---- telefones úteis ------------------------------------------------------
    uteis = []
    for i in range(n_uteis):
        nome = UTEIS_NOMES[i % len(UTEIS_NOMES)]
        if i >= len(UTEIS_NOMES):
            nome = f"{nome} {i // len(UTEIS_NOMES) + 1}"
        uteis.append({
            "id": f"UTL{i + 1:04d}", "nome": nome, "tipo": "Telefone",
            "valor": f"(27) 3333-{i:04d}",
        })

    return {"comarcas": comarcas, "foruns": foruns, "nos": nos, "contatos": contatos, "uteis": uteis}


def main() -> int:
    p = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    p.add_argument("--escala", type=int, default=10, help="multiplicador das contagens do seed (1..11; padrão 10)")
    p.add_argument("--seed", type=int, default=2718, help="semente do random.Random (padrão 2718)")
    p.add_argument("--out", help="arquivo de saída (padrão: stdout)")
    a = p.parse_args()
    if not 1 <= a.escala <= 11:
        p.error("--escala precisa estar entre 1 e 11 (UNI#### só tem 4 dígitos)")

    base = gerar(a.escala, a.seed)
    resumo = (
        f"base sintética: escala={a.escala} seed={a.seed} "
        f"comarcas={len(base['comarcas']) - 1} (+Sede) foruns={len(base['foruns'])} "
        f"nos={len(base['nos'])} contatos={len(base['contatos'])} uteis={len(base['uteis'])}"
    )
    texto = json.dumps(base, ensure_ascii=False, indent=1) + "\n"
    if a.out:
        with open(a.out, "w", encoding="utf-8") as fh:
            fh.write(texto)
    else:
        sys.stdout.write(texto)
    print(resumo, file=sys.stderr)
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
