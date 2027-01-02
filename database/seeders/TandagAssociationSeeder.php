<?php

namespace Database\Seeders;

use App\Models\Association;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Rice sector associations of Tandag City. Safe to run again: existing associations are left unchanged.
 * Pins are approximate barangay positions © OpenStreetMap contributors (ODbL).
 */
class TandagAssociationSeeder extends Seeder
{
    private const PLACES = [
        'Awasian' => [9.071056, 126.167840],
        'Bioto' => [9.070212, 126.179370],
        'Buenavista' => [9.114602, 126.158929],
        'Mabua' => [9.070047, 126.203510],
        'Mabuhay' => [9.004623, 126.126271],
        'Maitum' => [9.046778, 126.130218],
        'Maticdum' => [9.028481, 126.152307],
        'Pandanon' => [9.052444, 126.139359],
        'Quezon' => [9.058517, 126.165411],
        'Rosario' => [9.050546, 126.209044],
        'San Agustin Norte' => [9.094284, 126.161058],
        'San Isidro' => [9.050422, 126.163210],
        'San Jose' => [9.050550, 126.179957],
        'Tandag City' => [9.079852, 126.197665],
    ];

    /** Name, chairperson, place used for the pin, and address. No address means the barangay was not given. */
    private const ASSOCIATIONS = [
        ['Awasian Rainfed Farmer Association', 'Saturnina L. Mendez', 'Awasian', 'Brgy. Awasian'],
        ['Saint Felomine Farmers Irrigators Association Inc', 'Eduardo C. Aspirin', 'Awasian', 'Brgy. Awasian'],
        ['Bioto Tandag Farmers Association', 'Alipio J. Fernandez Jr', 'Bioto', 'Brgy. Bioto'],
        ['Buenavista Salvacion Farmer Irrigators Association Inc', 'Cristina P. Delicona', 'Buenavista', 'Brgy. Buenavista or Brgy. Salvacion'],
        ['Mabua Farmers Association', 'Tripon P. Madelo', 'Mabua', 'Brgy. Mabua'],
        ['Mabuhay Farmers Association of Tandag City Inc', 'Celerino M. Leonis', 'Mabuhay', 'Brgy. Mabuhay'],
        ['Maitom Farmers Association of Tandag City Inc', 'Rosemie E. Crismas', 'Maitum', 'Brgy. Maitum'],
        ['Maitom Sagmon Farmers Irrigators Association Inc', 'Alicia C. Salazar', 'Maitum', 'Brgy. Maitum'],
        ['Maticdum Farmers Multi-Purpose Cooperative', 'Ramon R. Agrabio', 'Maticdum', 'Brgy. Maticdum'],
        ['Buwahan Maticdum Irrigators Association Inv', 'David C. Alngog Jr', 'Maticdum', 'Brgy. Maticdum'],
        ['Pandanon Coconut Farmers Marketing Cooperative', 'Zacarias B. Quezada', 'Pandanon', 'Brgy. Pandanon'],
        ['Mantaya Farmers Association', 'Romeo S. Estandarte Jr', 'Tandag City', null],
        ['Quezon Farmers Association of Tandag City Inc', 'Leo S. Novo', 'Quezon', 'Brgy. Quezon'],
        ['Tabon-Tabon Multi-Purpose Cooperative', 'Nardito M. Murite', 'Quezon', 'Tabon-Tabon, Brgy. Quezon'],
        ['Maligaya Farmers Association', 'Eleazar A. Montecalvo', 'Rosario', 'Maligaya, Brgy. Rosario'],
        ['Tanabog Maligaya III Irrigators Association Inc', 'Roger C. Laraga', 'Rosario', 'Purok Maligaya III, Tanabog, Brgy. Rosario'],
        ['Bagsak Kinabutan Farmers Association', 'Ruel P. Sitoy', 'Tandag City', null],
        ['San Agustin Norte Farmers Association', 'Adrian E. Ortiz', 'San Agustin Norte', 'Brgy. San Agustin Norte'],
        ['Saint Isidore Farmers Irrigators Association Inc', 'Danilo J. Gerona', 'Tandag City', null],
        ['San Isidro Farmers Association', 'Alma C. Adlaon', 'San Isidro', 'Brgy. San Isidro'],
        ['San Jose Agricultural Farmers Association', 'Martin G. Olay', 'San Jose', 'Brgy. San Jose'],
    ];

    public function run(): void
    {
        DB::transaction(function () {
            foreach (self::ASSOCIATIONS as [$name, $contact, $place, $address]) {
                [$latitude, $longitude] = self::PLACES[$place];
                Association::firstOrCreate(
                    ['name' => $name, 'municipality' => 'Tandag City', 'province' => 'Surigao del Sur'],
                    compact('contact', 'address', 'latitude', 'longitude'),
                );
            }
        });
    }
}
