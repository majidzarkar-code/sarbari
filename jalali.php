<?php
// jalali.php — تبدیل تاریخ میلادی ↔ شمسی

function gregorian_to_jalali($gy, $gm, $gd) {
    $gdm = array(0,31,59,90,120,151,181,212,243,273,304,334);
    $gy2 = ($gm > 2) ? ($gy + 1) : $gy;
    $days = 355666 + (365*$gy) + ((int)(($gy2+3)/4)) - ((int)(($gy2+99)/100)) 
          + ((int)(($gy2+399)/400)) + $gd + $gdm[$gm-1];
    $jy = -1595 + (33 * ((int)($days/12053)));
    $days %= 12053;
    $jy += 4 * ((int)($days/1461));
    $days %= 1461;
    if ($days > 365) {
        $jy += (int)(($days-1)/365);
        $days = ($days-1) % 365;
    }
    if ($days < 186) { $jm = 1 + (int)($days/31); $jd = 1 + ($days%31); }
    else { $jm = 7 + (int)(($days-186)/30); $jd = 1 + (($days-186)%30); }
    return array($jy, $jm, $jd);
}

function jalali_to_gregorian($jy, $jm, $jd) {
    $jy += 1595;
    $days = -355668 + (365*$jy) + (((int)($jy/33))*8) + ((int)((($jy%33)+3)/4))
          + $jd + (($jm < 7) ? ($jm-1)*31 : (($jm-7)*30)+186);
    $gy = 400 * ((int)($days/146097));
    $days %= 146097;
    if ($days > 36524) { $gy += 100 * ((int)(--$days/36524)); $days %= 36524; if ($days >= 365) $days++; }
    $gy += 4 * ((int)($days/1461));
    $days %= 1461;
    if ($days > 365) { $gy += (int)(($days-1)/365); $days = ($days-1)%365; }
    $gd = $days + 1;
    $sa = array(0,31,(($gy%4==0 && $gy%100!=0) || ($gy%400==0))?29:28,31,30,31,30,31,31,30,31,30,31);
    for ($gm = 0; $gm < 13 && $gd > $sa[$gm]; $gm++) $gd -= $sa[$gm];
    return array($gy, $gm, $gd);
}

function toJalali($date, $withTime = false) {
    if (!$date || $date === '0000-00-00' || $date === '0000-00-00 00:00:00') return '-';
    $ts = strtotime($date);
    if ($ts === false) return '-';
    list($jy, $jm, $jd) = gregorian_to_jalali((int)date('Y',$ts), (int)date('n',$ts), (int)date('j',$ts));
    $result = sprintf('%04d/%02d/%02d', $jy, $jm, $jd);
    if ($withTime) $result .= ' - ' . date('H:i', $ts);
    return $result;
}

function toJalaliFull($date) {
    if (!$date || $date === '0000-00-00') return '-';
    $ts = strtotime($date);
    if ($ts === false) return '-';
    list($jy, $jm, $jd) = gregorian_to_jalali((int)date('Y',$ts), (int)date('n',$ts), (int)date('j',$ts));
    return sprintf('%d %s %d - %s:%s', $jd, jalaliMonthName($jm), $jy, date('H',$ts), date('i',$ts));
}

function toJalaliInput($date) {
    if (!$date || $date === '0000-00-00') return '';
    $ts = strtotime($date);
    if ($ts === false) return '';
    list($jy, $jm, $jd) = gregorian_to_jalali((int)date('Y',$ts), (int)date('n',$ts), (int)date('j',$ts));
    return sprintf('%04d/%02d/%02d', $jy, $jm, $jd);
}

function todayJalali() {
    return toJalali(date('Y-m-d'));
}

function jalaliMonthName($m) {
    $months = array(1=>'فروردین',2=>'اردیبهشت',3=>'خرداد',4=>'تیر',5=>'مرداد',6=>'شهریور',
                    7=>'مهر',8=>'آبان',9=>'آذر',10=>'دی',11=>'بهمن',12=>'اسفند');
    return isset($months[$m]) ? $months[$m] : '';
}

// تبدیل رشته شمسی (۱۴۰۳/۰۷/۱۵) به میلادی
function jalaliToDate($jalaliStr) {
    if (empty($jalaliStr)) return null;
    $jalaliStr = str_replace(
        array('۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'),
        array('0','1','2','3','4','5','6','7','8','9'),
        $jalaliStr
    );
    $jalaliStr = str_replace('-', '/', $jalaliStr);
    $parts = explode('/', $jalaliStr);
    if (count($parts) !== 3) return null;
    $jy = (int)$parts[0]; $jm = (int)$parts[1]; $jd = (int)$parts[2];
    if ($jy < 1300 || $jy > 1500) return null;
    if ($jm < 1 || $jm > 12) return null;
    if ($jd < 1 || $jd > 31) return null;
    list($gy, $gm, $gd) = jalali_to_gregorian($jy, $jm, $jd);
    return sprintf('%04d-%02d-%02d', $gy, $gm, $gd);
}