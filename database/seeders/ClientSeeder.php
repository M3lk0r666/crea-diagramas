<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\DiagramProject;
use Illuminate\Database\Seeder;

class ClientSeeder extends Seeder
{
    /**
     * Clientes demo realistas con algunos diagramas de ejemplo por cliente.
     */
    public function run(): void
    {
        $demo = [
            'Hotel Sevilla' => [
                'description' => 'Cadena hotelera — 3 sitios',
                'areas' => ['Lobby Planta Baja', 'Sala de Servidores', 'Torre Norte Piso 3'],
            ],
            'Campus Universitario Norte' => [
                'description' => 'Red académica multi-edificio',
                'areas' => ['Edificio de Rectoría', 'Laboratorios de Cómputo'],
            ],
            'Corporativo Andes' => [
                'description' => 'Oficinas corporativas',
                'areas' => ['Data Center Principal', 'Piso Ejecutivo'],
            ],
            'Clínica Santa María' => [
                'description' => 'Centro médico',
                'areas' => ['Urgencias', 'Imagenología'],
            ],
        ];

        foreach ($demo as $name => $data) {
            $client = Client::create([
                'name' => $name,
                'description' => $data['description'],
            ]);

            foreach ($data['areas'] as $area) {
                DiagramProject::create([
                    'client_id' => $client->id,
                    'name' => $area,
                    'type' => 'vectorial',
                    'canvas_json' => null,
                ]);
            }
        }
    }
}
