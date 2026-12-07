<?php

declare(strict_types=1);

namespace App\Modules\Wallets\Domain;

use InvalidArgumentException;

final class ReceivingAddress
{
    public static function normalize(string $currency, string $network, string $address): string
    {
        if ($currency === 'ETH' && preg_match('/^0x[0-9a-f]{40}$/iD', $address)) {
            return strtolower($address);
        }

        if ($currency === 'BTC') {
            $mainnet = $network === 'mainnet';
            $prefix = $mainnet ? 'bc' : 'tb';
            if (self::validWitness($address, $prefix)) {
                return strtolower($address);
            }
            $versions = $mainnet ? [0, 5] : [111, 196];
        } elseif ($currency === 'USDT') {
            $versions = [65];
        } else {
            throw new InvalidArgumentException("Invalid $currency address.");
        }

        if (self::validBase58($address, $versions)) {
            return $address;
        }

        throw new InvalidArgumentException("Invalid $currency address for $network.");
    }

    private static function validBase58(string $address, array $versions): bool
    {
        if (strlen($address) < 26 || strlen($address) > 35) {
            return false;
        }
        $number = '0';
        foreach (str_split($address) as $char) {
            $digit = strpos('123456789ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz', $char);
            if ($digit === false) {
                return false;
            }
            $number = bcadd(bcmul($number, '58', 0), (string) $digit, 0);
        }

        $bytes = '';
        while (bccomp($number, '0', 0) > 0) {
            $bytes = chr((int) bcmod($number, '256', 0)).$bytes;
            $number = bcdiv($number, '256', 0);
        }
        $bytes = str_repeat("\0", strspn($address, '1')).$bytes;
        if (strlen($bytes) !== 25 || !in_array(ord($bytes[0]), $versions, true)) {
            return false;
        }
        $digest = hash('sha256', hash('sha256', substr($bytes, 0, 21), true), true);

        return substr($bytes, 21) === substr($digest, 0, 4);
    }

    private static function validWitness(string $address, string $prefix): bool
    {
        if ($address !== strtolower($address) && $address !== strtoupper($address)) {
            return false;
        }
        $address = strtolower($address);
        if (!str_starts_with($address, $prefix.'1') || strlen($address) > 90) {
            return false;
        }

        $values = [];
        foreach (str_split(substr($address, strlen($prefix) + 1)) as $char) {
            $value = strpos('qpzry9x8gf2tvdw0s3jn54khce6mua7l', $char);
            if ($value === false) {
                return false;
            }
            $values[] = $value;
        }
        if (count($values) < 11 || $values[0] > 16) {
            return false;
        }

        $program = array_slice($values, 1, -6);
        $bits = count($program) * 5;
        $padding = $bits % 8;
        $size = intdiv($bits, 8);
        if ($padding >= 5 || (end($program) & ((1 << $padding) - 1)) !== 0
            || $size < 2 || $size > 40 || ($values[0] === 0 && !in_array($size, [20, 32], true))) {
            return false;
        }

        $expanded = [ord($prefix[0]) >> 5, ord($prefix[1]) >> 5, 0, ord($prefix[0]) & 31, ord($prefix[1]) & 31];
        $checksum = 1;
        foreach (array_merge($expanded, $values) as $value) {
            $top = $checksum >> 25;
            $checksum = (($checksum & 0x1ffffff) << 5) ^ $value;
            foreach ([0x3b6a57b2, 0x26508e6d, 0x1ea119fa, 0x3d4233dd, 0x2a1462b3] as $i => $generator) {
                if (($top >> $i) & 1) {
                    $checksum ^= $generator;
                }
            }
        }

        return $checksum === ($values[0] === 0 ? 1 : 0x2bc830a3);
    }
}
