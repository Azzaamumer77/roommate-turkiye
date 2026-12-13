<?php

namespace App\Domains\Reference;

/**
 * Initial platform vocabulary. Order of each entry: tr, en, ur, ar, ru, es.
 * Administrators can rename or deactivate the rows afterwards.
 */
final class Terms
{
    public const LOCALES = ['tr', 'en', 'ur', 'ar', 'ru', 'es'];

    public const LISTING_TYPES = [
        'apartment' => ['Tüm daire', 'Entire apartment', 'پورا اپارٹمنٹ', 'شقة كاملة', 'Квартира целиком', 'Apartamento completo'],
        'studio' => ['Stüdyo', 'Studio', 'اسٹوڈیو', 'استوديو', 'Студия', 'Estudio'],
        'private_room' => ['Özel oda', 'Private room', 'نجی کمرہ', 'غرفة خاصة', 'Отдельная комната', 'Habitación privada'],
        'shared_room' => ['Paylaşımlı oda', 'Shared room', 'مشترکہ کمرہ', 'غرفة مشتركة', 'Общая комната', 'Habitación compartida'],
        'bed_space' => ['Yatak', 'Bed space', 'بیڈ اسپیس', 'سرير', 'Койко-место', 'Plaza en habitación'],
        'dormitory' => ['Öğrenci yurdu', 'Student dormitory', 'طلبہ ہاسٹل', 'سكن طلابي', 'Студенческое общежитие', 'Residencia de estudiantes'],
        'temporary' => ['Geçici konaklama', 'Temporary accommodation', 'عارضی رہائش', 'سكن مؤقت', 'Временное жильё', 'Alojamiento temporal'],
    ];

    public const PROPERTY_TYPES = [
        'apartment' => ['Daire', 'Apartment', 'اپارٹمنٹ', 'شقة', 'Квартира', 'Apartamento'],
        'studio' => ['Stüdyo daire', 'Studio flat', 'اسٹوڈیو فلیٹ', 'شقة استوديو', 'Квартира-студия', 'Estudio'],
        'house' => ['Müstakil ev', 'House', 'مکان', 'منزل', 'Дом', 'Casa'],
        'residence' => ['Rezidans', 'Serviced residence', 'ریزیڈنس', 'مجمع سكني', 'Апарт-комплекс', 'Residencial'],
        'dormitory' => ['Yurt binası', 'Dormitory building', 'ہاسٹل عمارت', 'مبنى سكن طلابي', 'Здание общежития', 'Edificio de residencia'],
    ];

    public const PROPERTY_AMENITIES = [
        'elevator' => ['Asansör', 'Lift', 'لفٹ', 'مصعد', 'Лифт', 'Ascensor'],
        'balcony' => ['Balkon', 'Balcony', 'بالکونی', 'شرفة', 'Балкон', 'Balcón'],
        'kitchen' => ['Mutfak', 'Kitchen', 'باورچی خانہ', 'مطبخ', 'Кухня', 'Cocina'],
        'internet' => ['İnternet', 'Internet', 'انٹرنیٹ', 'إنترنت', 'Интернет', 'Internet'],
        'washing_machine' => ['Çamaşır makinesi', 'Washing machine', 'واشنگ مشین', 'غسالة ملابس', 'Стиральная машина', 'Lavadora'],
        'dishwasher' => ['Bulaşık makinesi', 'Dishwasher', 'ڈش واشر', 'غسالة صحون', 'Посудомоечная машина', 'Lavavajillas'],
        'parking' => ['Otopark', 'Parking', 'پارکنگ', 'موقف سيارات', 'Парковка', 'Aparcamiento'],
    ];

    public const ROOM_AMENITIES = [
        'desk' => ['Çalışma masası', 'Study desk', 'مطالعہ میز', 'مكتب دراسة', 'Рабочий стол', 'Escritorio'],
        'wardrobe' => ['Dolap', 'Wardrobe', 'الماری', 'خزانة ملابس', 'Шкаф', 'Armario'],
        'air_conditioning' => ['Klima', 'Air conditioning', 'ایئر کنڈیشنر', 'تكييف', 'Кондиционер', 'Aire acondicionado'],
        'private_bathroom' => ['Özel banyo', 'Private bathroom', 'نجی باتھ روم', 'حمام خاص', 'Отдельный санузел', 'Baño privado'],
        'lockable_door' => ['Kilitli kapı', 'Lockable door', 'تالا لگنے والا دروازہ', 'باب بقفل', 'Дверь с замком', 'Puerta con cerradura'],
    ];

    public const HOUSE_RULES = [
        'no_smoking' => ['Sigara içilmez', 'No smoking', 'سگریٹ نوشی منع', 'ممنوع التدخين', 'Не курить', 'No fumar'],
        'no_pets' => ['Evcil hayvan yok', 'No pets', 'پالتو جانور منع', 'ممنوع الحيوانات الأليفة', 'Без животных', 'Sin mascotas'],
        'no_parties' => ['Parti yok', 'No parties', 'پارٹی منع', 'ممنوع الحفلات', 'Без вечеринок', 'Sin fiestas'],
        'quiet_hours' => ['Sessiz saatler', 'Quiet hours', 'خاموشی کے اوقات', 'ساعات هدوء', 'Часы тишины', 'Horas de silencio'],
        'guests_limited' => ['Misafir sınırlaması', 'Limited overnight guests', 'رات کے مہمان محدود', 'ضيوف المبيت محدودون', 'Гости с ночёвкой ограничены', 'Invitados a dormir limitados'],
    ];
}
