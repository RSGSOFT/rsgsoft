<?php

return [
    'validation' => [
        'required' => '“:attribute” maydonini toʻldiring.',
        'string' => '“:attribute” maydonida matn boʻlishi kerak.',
        'min' => '“:attribute” maydonida kamida :min ta belgi boʻlishi kerak.',
        'max' => '“:attribute” maydonida :max tadan ortiq belgi boʻlmasligi kerak.',
        'email' => 'Email manzilini toʻgʻri kiriting, masalan: name@example.com.',
        'phone_format' => 'Telefon raqamida faqat raqamlar, boʻsh joy va + ( ) - . belgilari boʻlishi mumkin.',
        'phone_digits' => 'Telefon raqamida :min tadan :max tagacha raqam boʻlishi kerak.',
        'type' => 'Soʻrov turi notoʻgʻri. Sahifani yangilab, qayta urinib koʻring.',
        'interest' => 'Roʻyxatdan mavzuni tanlang.',
        'stores_count' => 'Doʻkonlar sonini roʻyxatdan tanlang.',
        'product_unavailable' => 'Bu mahsulot hozir mavjud emas. Sahifani yangilab, qayta urinib koʻring.',
        'edition_unavailable' => 'Bu tarif hozir mavjud emas. Sahifani yangilab, qayta urinib koʻring.',
        'edition_mismatch' => 'Bu tarif tanlangan mahsulotga tegishli emas. Sahifani yangilab, qayta urinib koʻring.',
        'vendor_unavailable' => 'Bu hamkor hozir mavjud emas. Sahifani yangilab, qayta urinib koʻring.',
        'consent' => 'Soʻrovni yuborish uchun shaxsiy maʼlumotlarni qayta ishlashga rozilik bering.',
    ],
    'attributes' => [
        'type' => 'Soʻrov turi',
        'interest' => 'Mavzu',
        'name' => 'Ismingiz',
        'phone' => 'Telefon',
        'company' => 'Kompaniya',
        'email' => 'Email',
        'stores_count' => 'Doʻkonlar soni',
        'message' => 'Xabar',
        'product_id' => 'Mahsulot',
        'edition_id' => 'Tarif',
        'vendor_id' => 'Hamkor',
        'consent' => 'Rozilik',
    ],
    'limit' => [
        'message' => 'Soʻnggi bir soatda bu manzildan juda koʻp soʻrov yuborildi. Keyinroq qayta urinib koʻring.',
    ],
];
