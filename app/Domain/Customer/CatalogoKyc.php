<?php

namespace App\Domain\Customer;

/**
 * Onboarding catalogs shared by the customer form and its validation.
 */
final class CatalogoKyc
{
    /** @var array<string, string> */
    public const TIPOS_DOCUMENTO = [
        'CC' => 'Cédula de ciudadanía (CC)',
        'CE' => 'Cédula de extranjería (CE)',
        'PA' => 'Pasaporte (PA)',
        'PPT' => 'Permiso por Protección Temporal (PPT)',
    ];

    /** @var array<string, string> */
    public const SEXOS = ['F' => 'Femenino', 'M' => 'Masculino'];

    /** @var array<string, string> */
    public const ESTADOS_CIVILES = [
        'soltero' => 'Soltero(a)',
        'casado' => 'Casado(a)',
        'concubinato' => 'Unión estable de hecho',
        'divorciado' => 'Divorciado(a)',
        'viudo' => 'Viudo(a)',
    ];

    /**
     * Colombian departments (plus the Capital District) with their main municipalities.
     *
     * @var array<string, list<string>>
     */
    public const DEPARTAMENTOS = [
        'Amazonas' => ['Leticia', 'Puerto Nariño'],
        'Antioquia' => ['Medellín', 'Bello', 'Itagüí', 'Envigado', 'Rionegro', 'Apartadó', 'Turbo', 'Sabaneta', 'Caucasia'],
        'Arauca' => ['Arauca', 'Saravena', 'Tame'],
        'Atlántico' => ['Barranquilla', 'Soledad', 'Malambo', 'Puerto Colombia', 'Sabanalarga'],
        'Bogotá D.C.' => ['Bogotá'],
        'Bolívar' => ['Cartagena de Indias', 'Magangué', 'Turbaco', 'El Carmen de Bolívar'],
        'Boyacá' => ['Tunja', 'Duitama', 'Sogamoso', 'Chiquinquirá', 'Paipa'],
        'Caldas' => ['Manizales', 'La Dorada', 'Chinchiná', 'Villamaría'],
        'Caquetá' => ['Florencia', 'San Vicente del Caguán'],
        'Casanare' => ['Yopal', 'Aguazul', 'Villanueva'],
        'Cauca' => ['Popayán', 'Santander de Quilichao', 'Puerto Tejada'],
        'Cesar' => ['Valledupar', 'Aguachica', 'Agustín Codazzi'],
        'Chocó' => ['Quibdó', 'Istmina'],
        'Córdoba' => ['Montería', 'Cereté', 'Lorica', 'Sahagún'],
        'Cundinamarca' => ['Soacha', 'Chía', 'Zipaquirá', 'Facatativá', 'Fusagasugá', 'Girardot', 'Mosquera', 'Madrid', 'Funza', 'Cajicá'],
        'Guainía' => ['Inírida'],
        'Guaviare' => ['San José del Guaviare'],
        'Huila' => ['Neiva', 'Pitalito', 'Garzón', 'La Plata'],
        'La Guajira' => ['Riohacha', 'Maicao', 'Uribia', 'San Juan del Cesar'],
        'Magdalena' => ['Santa Marta', 'Ciénaga', 'Fundación', 'El Banco'],
        'Meta' => ['Villavicencio', 'Acacías', 'Granada', 'Puerto López'],
        'Nariño' => ['Pasto', 'Tumaco', 'Ipiales'],
        'Norte de Santander' => ['Cúcuta', 'Ocaña', 'Pamplona', 'Villa del Rosario', 'Los Patios'],
        'Putumayo' => ['Mocoa', 'Puerto Asís', 'Orito'],
        'Quindío' => ['Armenia', 'Calarcá', 'Montenegro', 'La Tebaida'],
        'Risaralda' => ['Pereira', 'Dosquebradas', 'Santa Rosa de Cabal', 'La Virginia'],
        'San Andrés y Providencia' => ['San Andrés', 'Providencia'],
        'Santander' => ['Bucaramanga', 'Floridablanca', 'Girón', 'Piedecuesta', 'Barrancabermeja', 'San Gil'],
        'Sucre' => ['Sincelejo', 'Corozal', 'San Marcos'],
        'Tolima' => ['Ibagué', 'Espinal', 'Melgar', 'Honda'],
        'Valle del Cauca' => ['Cali', 'Palmira', 'Buenaventura', 'Tuluá', 'Cartago', 'Buga', 'Jamundí', 'Yumbo'],
        'Vaupés' => ['Mitú'],
        'Vichada' => ['Puerto Carreño'],
    ];

    /** @var array<string, string> */
    public const SITUACIONES_LABORALES = [
        'dependiente' => 'Empleado en relación de dependencia',
        'independiente' => 'Trabajador independiente / comerciante',
        'jubilado' => 'Jubilado o pensionado',
        'estudiante' => 'Estudiante',
        'desempleado' => 'Sin empleo',
    ];

    /** @var array<string, string> */
    public const MONEDAS = ['COP' => 'Pesos colombianos (COP)', 'USD' => 'Dólares (USD)'];

    /** @var array<string, string> */
    public const ORIGENES_FONDOS = [
        'salario' => 'Salario',
        'negocio' => 'Negocio propio',
        'pension' => 'Pensión o jubilación',
        'inversiones' => 'Rendimiento de inversiones',
        'remesas' => 'Remesas familiares',
        'herencia' => 'Herencia o donación',
        'otros' => 'Otros',
    ];

    /** @var array<string, string> */
    public const TIPOS_SOCIEDAD = [
        'sas' => 'Sociedad por Acciones Simplificada (S.A.S.)',
        'sa' => 'Sociedad Anónima (S.A.)',
        'ltda' => 'Sociedad Limitada (Ltda.)',
        'sca' => 'Sociedad en Comandita por Acciones (S.C.A.)',
        'unipersonal' => 'Empresa unipersonal (E.U.)',
        'esal' => 'Entidad sin ánimo de lucro (ESAL)',
    ];
}
