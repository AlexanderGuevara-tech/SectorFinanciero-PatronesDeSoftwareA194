<?php

namespace App\Http\Controllers;

use App\Domain\Customer\CatalogoKyc;
use App\Domain\Customer\Cliente;
use App\Domain\Customer\PerfilKyc;
use App\Domain\Customer\RepositorioClientes;
use App\Http\Requests\PeticionClienteCrear;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ControladorClientes extends Controller
{
    public function __construct(private RepositorioClientes $repositorio) {}

    public function index(Request $request): View
    {
        $documento = $request->string('documento')->toString();
        $clientes = $documento === ''
            ? $this->repositorio->todos()
            : array_values(array_filter(
                $this->repositorio->todos(),
                fn ($cliente): bool => str_contains($cliente->numeroDocumento(), $documento)
                    || str_contains(strtolower($cliente->nombre()), strtolower($documento)),
            ));

        return view('clientes.index', [
            'clientes' => $clientes,
            'documento' => $documento,
            'usuario' => $request->user()->load('roles'),
            'navegacion' => ControladorPanel::navegacion(),
        ]);
    }

    public function create(Request $request): View
    {
        return view('clientes.create', [
            'catalogo' => new CatalogoKyc,
            'usuario' => $request->user()->load('roles'),
            'navegacion' => ControladorPanel::navegacion(),
        ]);
    }

    public function store(PeticionClienteCrear $request): RedirectResponse
    {
        $datos = $request->validated();
        $cliente = new Cliente(
            nombre: trim($datos['first_names'].' '.$datos['last_names']),
            tipoDocumento: $datos['doc_type'],
            numeroDocumento: $datos['doc_number'],
            email: $datos['email'],
            telefono: $datos['phone'],
            perfil: new PerfilKyc(
                nombres: $datos['first_names'],
                apellidos: $datos['last_names'],
                fechaNacimiento: $datos['birth_date'],
                nacionalidad: $datos['nationality'],
                sexo: $datos['gender'],
                estadoCivil: $datos['marital_status'],
                estado: $datos['state'],
                ciudad: $datos['city'],
                direccion: $datos['address'],
                codigoPostal: $datos['postal_code'],
                ocupacion: $datos['occupation'],
                situacionLaboral: $datos['employment_status'],
                empleador: ($datos['employer'] ?? '') === '' ? null : $datos['employer'],
                ingresoMensual: (string) $datos['monthly_income'],
                monedaIngreso: $datos['income_currency'],
                origenFondos: $datos['source_of_funds'],
            ),
        );
        $this->repositorio->guardar($cliente);

        return redirect()->route('admin.clientes.index')->with('exito', 'Cliente creado correctamente.');
    }
}
