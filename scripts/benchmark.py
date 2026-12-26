#!/usr/bin/env python3
"""Mede p50/p95 por rota da v3 contra um servidor local, só com a stdlib.

Uso:
    python3 scripts/benchmark.py --base http://127.0.0.1:8011 --repeticoes 60

O cliente é HTTP/1.1 sequencial (sem concorrência): serve para comparar duas
execuções na mesma máquina (com e sem o índice trigram, antes e depois de uma
mudança), não para estimar produção. O servidor medido é o embutido do PHP
(`php artisan serve --no-reload` / `php -S`), um processo só — o número por
requisição inclui o boot do Laravel. Saída: tabela markdown no stdout e, com
`--json`, o mesmo resultado em JSON. Qualquer resposta fora de 200 aborta a
rota (benchmark com 500 não vale).
"""
from __future__ import annotations

import argparse
import json
import math
import sys
import time
import urllib.error
import urllib.request

ROTAS = [
    ("/busca?q=vara", "Busca global (tela)"),
    ("/busca?q=vara&pagina=2", "Busca global, página 2 (tela)"),
    ("/api/v1/busca?q=vara&limite=20", "Busca global (API)"),
    ("/api/v1/contatos?tipo=Telefone&pagina=2", "Listagem paginada (API), página 2"),
    ("/api/v1/contatos?tipo=Telefone&q=secretaria", "Listagem com filtro de texto (API)"),
    ("/api/v1/locais/FOR0001/nos", "Nós do local (API)"),
    ("/local/FOR0001", "Ficha do local (tela)"),
    ("/comarca/MUN0001", "Comarca (tela)"),
]


def requisitar(url: str) -> tuple[int, str]:
    try:
        with urllib.request.urlopen(url, timeout=60) as resp:
            return resp.status, resp.read(400).decode("utf-8", "replace")
    except urllib.error.HTTPError as exc:
        return exc.code, exc.read(400).decode("utf-8", "replace")


def percentil(valores: list[float], q: float) -> float:
    ordenados = sorted(valores)
    i = max(0, min(len(ordenados) - 1, math.ceil(q * len(ordenados)) - 1))
    return ordenados[i]


def medir(base: str, rota: str, repeticoes: int, aquecimento: int) -> dict:
    url = base.rstrip("/") + rota
    for _ in range(aquecimento):
        status, corpo = requisitar(url)
        if status != 200:
            raise SystemExit(f"{rota}: aquecimento respondeu HTTP {status}: {corpo[:120]!r}")
    tempos: list[float] = []
    for _ in range(repeticoes):
        t0 = time.perf_counter()
        status, corpo = requisitar(url)
        tempos.append((time.perf_counter() - t0) * 1000)
        if status != 200:
            raise SystemExit(f"{rota}: HTTP {status}: {corpo[:120]!r}")
    return {
        "rota": rota, "status": 200,
        "p50_ms": round(percentil(tempos, 0.50), 1),
        "p95_ms": round(percentil(tempos, 0.95), 1),
        "min_ms": round(min(tempos), 1),
        "max_ms": round(max(tempos), 1),
        "media_ms": round(sum(tempos) / len(tempos), 1),
    }


def main() -> int:
    p = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    p.add_argument("--base", default="http://127.0.0.1:8011", help="URL do servidor local (padrão http://127.0.0.1:8011)")
    p.add_argument("--repeticoes", type=int, default=20, help="requisições medidas por rota (padrão 20)")
    p.add_argument("--aquecimento", type=int, default=5, help="requisições descartadas por rota (padrão 5)")
    p.add_argument("--json", dest="json_out", help="grava o resultado também neste arquivo JSON")
    a = p.parse_args()
    if a.repeticoes < 2:
        p.error("--repeticoes precisa ser ≥ 2")

    print(f"Base {a.base} — {a.repeticoes} requisições por rota "
          f"({a.aquecimento} de aquecimento), cliente sequencial, PHP embutido.")
    print()
    print("| Rota | p50 (ms) | p95 (ms) | mín (ms) | máx (ms) | HTTP |")
    print("|---|---:|---:|---:|---:|---:|", flush=True)

    resultados = []
    for rota, nome in ROTAS:
        r = medir(a.base, rota, a.repeticoes, a.aquecimento)
        r["nome"] = nome
        resultados.append(r)
        print(f"| `GET {r['rota']}` | {r['p50_ms']:.1f} | {r['p95_ms']:.1f} | "
              f"{r['min_ms']:.1f} | {r['max_ms']:.1f} | {r['status']} |", flush=True)

    if a.json_out:
        with open(a.json_out, "w", encoding="utf-8") as fh:
            json.dump({"base": a.base, "repeticoes": a.repeticoes,
                       "aquecimento": a.aquecimento, "rotas": resultados}, fh,
                      ensure_ascii=False, indent=1)
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
