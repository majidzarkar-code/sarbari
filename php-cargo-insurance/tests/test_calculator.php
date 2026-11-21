<?php
declare(strict_types=1);
require __DIR__.'/../src/Database.php';
require __DIR__.'/../src/PremiumCalculator.php';
$db=Database::connection();
$c=new PremiumCalculator($db);
$a=$c->calculate(['declared_value'=>10000000,'freight_cost'=>500000,'expected_profit_percent'=>10,'goods_type'=>'general','vehicle_type'=>'truck','has_route_risk'=>0,'route_distance_km'=>100,'franchise_percent'=>10]);
assert($a['insured_amount']===11500000.0);
assert($a['base_rate_percent']===0.35);
assert($a['premium_amount']===max(11500000*.35/100,50000.0));
$b=$c->calculate(['declared_value'=>100000,'freight_cost'=>0,'expected_profit_percent'=>0,'goods_type'=>'hazardous','vehicle_type'=>'pickup','has_route_risk'=>1,'route_distance_km'=>1500,'franchise_percent'=>10]);
assert($b['final_rate_percent']===1.2*1.2+.4);
echo "PASS: insured amount, tariff, risk, vehicle multiplier and minimum premium\n";print_r($a);
