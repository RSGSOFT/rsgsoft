<?php

namespace Database\Seeders;

use App\Models\HardwareType;
use Illuminate\Database\Seeder;

class HardwareTypeSeeder extends Seeder
{
    /**
     * Compatible hardware types (requirements §4). Safe to run repeatedly.
     */
    public function run(): void
    {
        $types = [
            'barcode-scanner' => ['uz' => 'Shtrix-kod skaneri', 'ru' => 'Сканер штрихкодов', 'en' => 'Barcode scanner'],
            'label-printer' => ['uz' => 'Yorliq printeri', 'ru' => 'Принтер этикеток', 'en' => 'Label printer'],
            'receipt-printer' => ['uz' => 'Chek printeri', 'ru' => 'Принтер чеков', 'en' => 'Receipt printer'],
            'scale' => ['uz' => 'Tarozi', 'ru' => 'Весы', 'en' => 'Scale'],
            'pda-terminal' => ['uz' => 'Maʼlumot yigʻish terminali (PDA)', 'ru' => 'Терминал сбора данных (PDA)', 'en' => 'PDA terminal'],
            'pos-terminal' => ['uz' => 'POS terminal', 'ru' => 'POS-терминал', 'en' => 'POS terminal'],
            'esl' => ['uz' => 'Elektron narx yorliqlari (ESL)', 'ru' => 'Электронные ценники (ESL)', 'en' => 'Electronic shelf labels (ESL)'],
            'kiosk' => ['uz' => 'Oʻz-oʻziga xizmat koʻrsatish kioski', 'ru' => 'Киоск самообслуживания', 'en' => 'Self-service kiosk'],
            'rfid-reader' => ['uz' => 'RFID oʻquvchi', 'ru' => 'RFID-считыватель', 'en' => 'RFID reader'],
        ];

        foreach ($types as $slug => $name) {
            HardwareType::updateOrCreate(['slug' => $slug], ['name' => $name]);
        }
    }
}
