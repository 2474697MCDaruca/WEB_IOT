UPDATE facilities
SET description=CONCAT_WS(CHAR(10),
    'Room Inclusions:',
    'Airconditioned Rooms',
    'Bed + Extra Mattress',
    'Own/ Common CR',
    'Own Kitchen',
    'Free use of Kitchen Utensils',
    'Free WiFi',
    'Details:',
    'Beach Front + Swimming Pool Access',
    'No Corkage Fee',
    'Entrance Fee:',
    'Adult Entrance Fee: 100',
    'Child Entrance Fee: 50',
    'Entrance fees apply separately from room rates.',
    'Highlight:',
    'PERFECT FOR FAMILY, BARKADA & TEAM OUTING!')
WHERE name IN ('Ocean Room 1','Ocean Room 2','Family Room 1','Family Room 2')
  AND type='room';
