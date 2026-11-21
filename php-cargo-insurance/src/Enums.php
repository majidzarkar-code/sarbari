<?php
declare(strict_types=1);
enum GoodsType:string { case GENERAL='general'; case FRAGILE='fragile'; case PERISHABLE='perishable'; case ELECTRONICS='electronics'; case HAZARDOUS='hazardous'; case LIQUID='liquid'; case BULK='bulk'; public function label():string{return match($this){self::GENERAL=>'عمومی',self::FRAGILE=>'شکستنی',self::PERISHABLE=>'فاسدشدنی',self::ELECTRONICS=>'لوازم الکترونیکی',self::HAZARDOUS=>'خطرناک',self::LIQUID=>'مایع',self::BULK=>'فله‌ای'};}}
enum Packaging:string {case STANDARD='standard';case WOODEN_CRATE='wooden_crate';case PALLET='pallet';case BULK='bulk';case CONTAINER='container';}
enum VehicleType:string {case TRUCK='truck';case TRAILER='trailer';case REFRIGERATED='refrigerated';case CONTAINER_CARRIER='container_carrier';case PICKUP='pickup';}
enum RequestStatus:string {case DRAFT='draft';case SUBMITTED='submitted';case QUOTED='quoted';case ISSUED='issued';case CANCELLED='cancelled';}
enum IncidentType:string {case ACCIDENT='accident';case THEFT='theft';case FIRE='fire';case DAMAGE='damage';case LOSS='loss';case OTHER='other';}
