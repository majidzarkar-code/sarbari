UPDATE cargos SET status = 'Delivered' 
WHERE status = 'InTransit' 
AND assigned_at IS NOT NULL 
AND assigned_at <= DATE_SUB(NOW(), INTERVAL 7 DAY);