<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Pedido\Models\Cliente;
use App\Domain\Pedido\Models\Pedido;
use App\Http\Controllers\Concerns\PaginaParaInertia;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ClienteRequest;
use App\Support\Celular;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Attributes\Controllers\Middleware;
use Inertia\Inertia;
use Inertia\Response;

/** Compradores. Se crean solos con su primer pedido; aquí se completan sus datos. */
#[Middleware('permiso:clientes')]
class ClienteController extends Controller
{
    use PaginaParaInertia;

    public function index(Request $request): Response
    {
        $buscar = $request->string('buscar')->trim()->toString();
        $clientes = Cliente::query()
            ->withCount(['pedidos as compras' => fn ($q) => $q->vendidos()])
            ->withSum(['pedidos as comprado' => fn ($q) => $q->vendidos()], 'total')
            ->addSelect(['saldo' => Pedido::query()->vendidos()->selectRaw('coalesce(sum(total - monto_pagado), 0)')->whereColumn('cliente_id', 'cliente.id')])
            ->when($buscar !== '', fn ($q) => $q->where(fn ($qq) => $qq->where('nombre', 'like', "%{$buscar}%")->orWhere('telefono', 'like', "{$buscar}%")))
            ->orderByDesc('id')->paginate(20)->withQueryString();

        return Inertia::render('Admin/Clientes/Index', [
            'clientes' => collect($clientes->items())->map(fn (Cliente $c) => [
                ...$c->only(['id', 'nombre', 'telefono', 'correo', 'nit', 'ciudad', 'direccion', 'nota']),
                'compras' => (int) $c->compras,
                'comprado' => (string) ($c->comprado ?? '0'),
                'saldo' => (string) $c->saldo,
                'whatsappUrl' => Celular::enlaceWhatsapp($c->telefono),
            ])->all(),
            'meta' => $this->meta($clientes),
            'filtros' => ['buscar' => $buscar],
        ]);
    }

    public function store(ClienteRequest $request): RedirectResponse
    {
        $cliente = Cliente::create($request->validated());

        return back()->with('success', "Cliente «{$cliente->nombre}» creado.");
    }

    public function update(ClienteRequest $request, Cliente $cliente): RedirectResponse
    {
        $cliente->update($request->validated());

        return back()->with('success', "Cliente «{$cliente->nombre}» actualizado.");
    }
}
