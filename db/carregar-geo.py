#!/usr/bin/env python3
"""Carrega o CSV de coordenadas no banco, idempotente na chave lógica do local.

Lê o CSV produzido por `db/geocodificar.py` (fora do git) e emite SQL em stdout,
numa única transação. Idempotente: rodar duas vezes atualiza as mesmas linhas em
vez de duplicar — a chave é o `local_id`, resolvido pelo `chave` do local.

Uso:
    python3 db/carregar-geo.py | psql "$URL" -v ON_ERROR_STOP=1
    python3 db/carregar-geo.py --csv /tmp/locais-geo.csv | psql ...

Só stdlib. Linha cujo `chave` não existe em `locais` é reportada em stderr e
ignorada — o CSV pode ser mais novo que a base, não o contrário.
"""
from __future__ import annotations

import argparse
import csv
import os
import sys

SAIDA_PADRAO = os.path.expanduser('~/Emprego/Projetos/dados/locais-geo.csv')
PRECISOES = {'endereco', 'cep', 'municipio', 'manual'}


def q(txt: str) -> str:
    return "'" + str(txt).replace("'", "''") + "'"


def num(txt: str) -> str:
    """Número com ponto decimal; recusa o que não for número."""
    float(txt)
    return txt


def main() -> int:
    p = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    p.add_argument('--csv', default=SAIDA_PADRAO)
    args = p.parse_args()

    if not os.path.exists(args.csv):
        print(f'ERRO: CSV não encontrado em {args.csv} — rode db/geocodificar.py antes.', file=sys.stderr)
        return 2

    linhas = list(csv.DictReader(open(args.csv, newline='', encoding='utf-8')))
    if not linhas:
        print('ERRO: CSV vazio.', file=sys.stderr)
        return 2

    sql = ['-- locais_geo: coordenada derivada do CEP (ideia 01). Idempotente por local_id.']
    ignoradas = []
    validas = 0
    for linha in linhas:
        chave = (linha.get('chave') or '').strip()
        precisao = (linha.get('precisao') or '').strip()
        if not chave or precisao not in PRECISOES:
            ignoradas.append(chave or '(sem chave)')
            continue
        try:
            lat, lon = num(linha['lat']), num(linha['lon'])
        except (KeyError, TypeError, ValueError):
            ignoradas.append(chave)
            continue
        fonte = (linha.get('fonte') or '').strip() or 'desconhecida'
        data = (linha.get('obtido_em') or '').strip() or 'CURRENT_DATE'
        data_sql = data if data == 'CURRENT_DATE' else f'DATE {q(data)}'
        validas += 1
        sql.append(f"""
INSERT INTO locais_geo (local_id, lat, lon, precisao, fonte, obtido_em)
SELECT id, {lat}, {lon}, {q(precisao)}, {q(fonte)}, {data_sql}
  FROM locais WHERE chave = {q(chave)}
ON CONFLICT (local_id) DO UPDATE
   SET lat = EXCLUDED.lat, lon = EXCLUDED.lon, precisao = EXCLUDED.precisao,
       fonte = EXCLUDED.fonte, obtido_em = EXCLUDED.obtido_em;""")

    print('BEGIN;')
    print('\n'.join(sql))
    print('COMMIT;')
    print(f'-- {validas} linha(s) na transação; {len(ignoradas)} ignorada(s) por chave vazia ou precisão inválida',
          file=sys.stderr)
    if ignoradas:
        print(f'-- ignoradas: {", ".join(ignoradas)}', file=sys.stderr)
    return 0


if __name__ == '__main__':
    sys.exit(main())
