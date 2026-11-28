<?php

namespace App\Infrastructure\Persistence;

use App\Domain\Customer\Cliente as ClienteDominio;
use App\Domain\Customer\PerfilKyc;
use App\Domain\Customer\RepositorioClientes;

final class RepositorioClientesEloquent implements RepositorioClientes
{
    public function guardar(ClienteDominio $cliente): void
    {
        $modelo = $cliente->id() === null
            ? new Cliente
            : Cliente::query()->findOrFail($cliente->id());

        $modelo->name = $cliente->nombre();
        $modelo->doc_type = $cliente->tipoDocumento();
        $modelo->doc_number = $cliente->numeroDocumento();
        $modelo->email = $cliente->email();
        $modelo->phone = $cliente->telefono();

        $perfil = $cliente->perfil();
        if ($perfil !== null) {
            $modelo->first_names = $perfil->nombres;
            $modelo->last_names = $perfil->apellidos;
            $modelo->birth_date = $perfil->fechaNacimiento;
            $modelo->nationality = $perfil->nacionalidad;
            $modelo->gender = $perfil->sexo;
            $modelo->marital_status = $perfil->estadoCivil;
            $modelo->state = $perfil->estado;
            $modelo->city = $perfil->ciudad;
            $modelo->address = $perfil->direccion;
            $modelo->postal_code = $perfil->codigoPostal;
            $modelo->occupation = $perfil->ocupacion;
            $modelo->employment_status = $perfil->situacionLaboral;
            $modelo->employer = $perfil->empleador;
            $modelo->monthly_income = $perfil->ingresoMensual;
            $modelo->income_currency = $perfil->monedaIngreso;
            $modelo->source_of_funds = $perfil->origenFondos;
        }

        $modelo->save();

        if ($cliente->id() === null) {
            $cliente->asignarId($modelo->id);
        }
    }

    public function porId(int $id): ?ClienteDominio
    {
        $modelo = Cliente::query()->find($id);

        return $modelo === null ? null : $this->mapear($modelo);
    }

    public function buscarPorDocumento(string $tipoDocumento, string $numeroDocumento): ?ClienteDominio
    {
        $modelo = Cliente::query()
            ->where('doc_type', $tipoDocumento)
            ->where('doc_number', $numeroDocumento)
            ->first();

        return $modelo === null ? null : $this->mapear($modelo);
    }

    public function todos(): array
    {
        return Cliente::query()->get()->map(fn (Cliente $cliente): ClienteDominio => $this->mapear($cliente))->all();
    }

    private function mapear(Cliente $modelo): ClienteDominio
    {
        return new ClienteDominio(
            nombre: $modelo->name,
            tipoDocumento: $modelo->doc_type,
            numeroDocumento: $modelo->doc_number,
            email: $modelo->email,
            telefono: $modelo->phone,
            id: (int) $modelo->id,
            perfil: $modelo->first_names === null ? null : new PerfilKyc(
                nombres: $modelo->first_names,
                apellidos: $modelo->last_names,
                fechaNacimiento: (string) $modelo->birth_date,
                nacionalidad: $modelo->nationality,
                sexo: $modelo->gender,
                estadoCivil: $modelo->marital_status,
                estado: $modelo->state,
                ciudad: $modelo->city,
                direccion: $modelo->address,
                codigoPostal: $modelo->postal_code,
                ocupacion: $modelo->occupation,
                situacionLaboral: $modelo->employment_status,
                empleador: $modelo->employer,
                ingresoMensual: (string) $modelo->monthly_income,
                monedaIngreso: $modelo->income_currency,
                origenFondos: $modelo->source_of_funds,
            ),
        );
    }
}
