<?php

namespace Database\Seeders;

use App\Models\Game;
use Illuminate\Database\Seeder;

class GameSeeder extends Seeder
{
    public const GAMES = [
        'Donjons & Dragons 5e', "L'Appel de Cthulhu", 'Pathfinder 2e', 'Warhammer Fantasy JDR',
        'Chroniques Oubliées', 'Vampire : la Mascarade', 'Star Wars : Aux confins de l\'Empire',
        'Catan', 'Dixit', 'Les Aventuriers du Rail', 'Codenames', '7 Wonders', 'Carcassonne',
        'Azul', 'Splendor', 'Pandemic', 'Terraforming Mars', 'Wingspan', 'Time Stories',
        'Magic : The Gathering', 'Warhammer 40 000', 'Unlock!', 'Loups-Garous de Thiercelieux',
    ];

    public function run(): void
    {
        foreach (self::GAMES as $name) {
            Game::firstOrCreate(['name' => $name]);
        }
    }
}
