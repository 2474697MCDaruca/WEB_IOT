UPDATE facilities
SET description=CONCAT_WS(CHAR(10),
    'Room Inclusions:',
    'Airconditioned Rooms',
    'Bed + Extra Mattress',
    'Own/ Common CR',
    'Own Kitchen',
    'Free use of Kitchen Utensils',
    'Free WiFi',
    'Open cottage / Tambayan Area use has a separate fee; ask reception for current rates',
    'Videoke available until 10 PM for an additional fee; ask reception for current rates',
    'Details:',
    'Beach Front + Swimming Pool Access',
    'Entrance fee applies; ask reception for current rates',
    'No Corkage Fee',
    'Highlight:',
    'PERFECT FOR FAMILY, BARKADA & TEAM OUTING!')
WHERE name IN ('Ocean Room 1','Ocean Room 2','Family Room 1','Family Room 2')
  AND type='room';
