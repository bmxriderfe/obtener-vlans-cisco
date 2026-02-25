#!/usr/local/bin/php -q
<?php

/**
 * script construido por Felipe Ramirez Farias para cargar todas las vlan de los accesos
 * en la base de datos
 * 
 * version: 1.0
 * autor: Felipe Ramirez Farias <feliperafarias@gmail.com>
 * colaboracion: Eduardo Cabrera Flores <lalo@eof.cl>
 * fecha: 01-08-2025
 *
 **/

if ($argc < 3) {
    echo "Usage: php obtener_vlans.php <host> <snmp_community>\n";
    exit(1);
}

$equipo = $argv[1];
$community = $argv[2];

// Validación básica
if (empty($host) || empty($community)) {
    echo "Ambos parametros requeridos.\n";
    exit(1);
}

$puertas = [];
$arr_modo_puertas = [];
$arr_hex1k = [];
$arr_hex2k = [];
$arr_hex3k = [];
$arr_hex4k = [];
$arr_vlan_access = [];
$arr_bin_vlans = [];
$arr_if_names = [];
$vlans_nativas = [];

snmp_set_valueretrieval(SNMP_VALUE_PLAIN);

// primero obtenemos las vlans untagged (nativas)
//CISCO-VTP-MIB::vlanTrunkPortNativeVlan
$nativas_tmp = @snmp2_real_walk($equipo, $community, ".1.3.6.1.4.1.9.9.46.1.6.1.1.5");
if (is_array($nativas_tmp)) {
    foreach ($nativas_tmp as $oid => $nombre) {
        if (preg_match('/\.(\d+)$/', $oid, $m)) {
            $vlans_nativas[$m[1]] = $nombre;
        }
    }
}

snmp_set_valueretrieval(SNMP_VALUE_LIBRARY);

// luego obtenemos los modos de los puertos (trunk - access)
//CISCO-VTP-MIB::vlanTrunkPortDynamicState
$modo_tmp = @snmp2_real_walk($equipo, $community, ".1.3.6.1.4.1.9.9.46.1.6.1.1.13");
if (!is_array($modo_tmp)) {
    exit;
}
foreach ($modo_tmp as $oid => $r) {
    preg_match('/^.*\.(\d+)$/', $oid, $m);
    preg_match('/^INTEGER:\s(\d+)$/', $r, $n);
    $arr_modo_puertas[$m[1]] = $n[1];
}

// obtenemos todas las vlans desde el segmento 0 al 1024
//CISCO-VTP-MIB::vlanTrunkPortVlansEnabled
$hex1k_tmp = @snmp2_real_walk($equipo, $community, ".1.3.6.1.4.1.9.9.46.1.6.1.1.4");
foreach ($hex1k_tmp as $oid => $r) {
    preg_match('/^.*\.(\d+)$/', $oid, $m);
    preg_match('/^Hex-STRING:\s(.*)$/s', $r, $n);
    if (isset($m[1]) and isset($n[1])) {
        $hex = preg_replace('/\s+/', '', $n[1]);
        $arr_hex1k[$m[1]] = $hex;
    }
}

// obtenemos todas las vlans desde 1000 a 2000
//CISCO-VTP-MIB::vlanTrunkPortVlansEnabled2k
$hex2k_tmp = @snmp2_real_walk($equipo, $community, ".1.3.6.1.4.1.9.9.46.1.6.1.1.17");
foreach ($hex2k_tmp as $oid => $r) {
    preg_match('/^.*\.(\d+)$/', $oid, $m);
    preg_match('/^Hex-STRING:\s(.*)$/s', $r, $n);
    if (isset($m[1]) and isset($n[1])) {
        $hex = preg_replace('/\s+/', '', $n[1]);
        $arr_hex2k[$m[1]] = $hex;
    }
}

// obtenemos todas las vlans desde 2000 a 3000
//CISCO-VTP-MIB::vlanTrunkPortVlansEnabled3k
$hex3k_tmp = @snmp2_real_walk($equipo, $community, ".1.3.6.1.4.1.9.9.46.1.6.1.1.18");
foreach ($hex3k_tmp as $oid => $r) {
    preg_match('/^.*\.(\d+)$/', $oid, $m);
    preg_match('/^Hex-STRING:\s(.*)$/s', $r, $n);
    if (isset($m[1]) and isset($n[1])) {
        $hex = preg_replace('/\s+/', '', $n[1]);
        $arr_hex3k[$m[1]] = $hex;
    }
}

// obtenemos todas las vlans desde 3000 a 4000
//CISCO-VTP-MIB::vlanTrunkPortVlansEnabled4k
$hex4k_tmp = @snmp2_real_walk($equipo, $community, ".1.3.6.1.4.1.9.9.46.1.6.1.1.19");
foreach ($hex4k_tmp as $oid => $r) {
    preg_match('/^.*\.(\d+)$/', $oid, $m);
    preg_match('/^Hex-STRING:\s(.*)$/s', $r, $n);
    if (isset($m[1]) and isset($n[1])) {
        $hex = preg_replace('/\s+/', '', $n[1]);
        $arr_hex4k[$m[1]] = $hex;
    }
}

//IF-MIB::ifName
$if_name = @snmp2_real_walk($equipo, $community, ".1.3.6.1.2.1.31.1.1.1.1");
foreach ($if_name as $oid => $r) {
    preg_match('/^.*\.(\d+)$/', $oid, $m);
    preg_match('/^STRING:\s"(.*)"$/', $r, $n);
    $arr_if_names[$m[1]] = $n[1];
}

// recorro los arreglos
foreach ($arr_modo_puertas as $if_index => $modo) {
    if ($modo = 1) // trunk
    {
        $bin1k = "";
        $bin2k = "";
        $bin3k = "";
        $bin4k = "";

        // 0-1024
        if (isset($arr_hex1k[$if_index])) {
            $hex1k = $arr_hex1k[$if_index];
            for ($i = 0; $i < strlen($hex1k); $i++) {
                $bin1k .= _hex2bin($hex1k[$i]);
            }
            while (strlen($bin1k) < 1024) {
                $bin1k .= "0";
            }
        }
        // 1024-2048
        if (isset($arr_hex2k[$if_index])) {
            $hex2k = $arr_hex2k[$if_index];
            for ($i = 0; $i < strlen($hex2k); $i++) {
                $bin2k .= _hex2bin($hex2k[$i]);
            }
            while (strlen($bin2k) < 1024) {
                $bin2k .= "0";
            }
        }
        // 2048-3072
        if (isset($arr_hex3k[$if_index])) {
            $hex3k = $arr_hex3k[$if_index];
            for ($i = 0; $i < strlen($hex3k); $i++) {
                $bin3k .= _hex2bin($hex3k[$i]);
            }
            while (strlen($bin3k) < 1024) {
                $bin3k .= "0";
            }
        }
        // 3072-4096
        if (isset($arr_hex4k[$if_index])) {
            $hex4k = $arr_hex4k[$if_index];
            for ($i = 0; $i < strlen($hex4k); $i++) {
                $bin4k .= _hex2bin($hex4k[$i]);
            }
            while (strlen($bin4k) < 1024) {
                $bin4k .= "0";
            }
        }

        $arr_bin_vlans[$if_index] = "$bin1k$bin2k$bin3k$bin4k";
    }
}

// armo los arreglos para formatearlos con la puerta y sus VLANS
foreach ($arr_bin_vlans as $if_index => $bin_vlans) {
    $arr_vlans = [];
    for ($i = 0; $i < strlen($bin_vlans); $i++) {
        if ($bin_vlans[$i] == "1") {
            //si esta nativa le agrego el flag
            if ($vlans_nativas[$if_index] == $i) {
                $arr_vlans[] = "{$i}u";
            } else {
                $arr_vlans[] = $i;
            }
        }
    }
    $pta_tmp = $arr_if_names[$if_index];
    $puertas[$pta_tmp] = $arr_vlans;
}

print_r($puertas);

function _hex2bin($c)
{
    if (!ctype_xdigit($c) || strlen($c) !== 1) {
        return "";
    }

    return str_pad(
        base_convert(strtoupper($c), 16, 2),
        4,
        "0",
        STR_PAD_LEFT
    );
}


