<?php

/*
 * This file is part of the Tax plugin for Shopclass.
 * Copyright (c) 2026 Navjot Tomer (Mindstellar) and contributors
 *
 * Distributed under the GNU General Public License v3.0 or later. See LICENSE.
 *
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

declare(strict_types=1);

namespace mindstellar\tax\India;

/**
 * India's states and union territories by GST state code, matched by name without case,
 * punctuation or the usual old and short spellings.
 */
final class States
{
    /** @var array<string,string> two-digit GST code => name */
    public const NAMES = array(
        '01' => 'Jammu and Kashmir', '02' => 'Himachal Pradesh', '03' => 'Punjab', '04' => 'Chandigarh',
        '05' => 'Uttarakhand', '06' => 'Haryana', '07' => 'Delhi', '08' => 'Rajasthan',
        '09' => 'Uttar Pradesh', '10' => 'Bihar', '11' => 'Sikkim', '12' => 'Arunachal Pradesh',
        '13' => 'Nagaland', '14' => 'Manipur', '15' => 'Mizoram', '16' => 'Tripura',
        '17' => 'Meghalaya', '18' => 'Assam', '19' => 'West Bengal', '20' => 'Jharkhand',
        '21' => 'Odisha', '22' => 'Chhattisgarh', '23' => 'Madhya Pradesh', '24' => 'Gujarat',
        '26' => 'Dadra and Nagar Haveli and Daman and Diu', '27' => 'Maharashtra', '29' => 'Karnataka',
        '30' => 'Goa', '31' => 'Lakshadweep', '32' => 'Kerala', '33' => 'Tamil Nadu', '34' => 'Puducherry',
        '35' => 'Andaman and Nicobar Islands', '36' => 'Telangana', '37' => 'Andhra Pradesh', '38' => 'Ladakh',
    );

    /** @var array<string,string> codes found in a GSTIN but not used as a buyer's state */
    private const GSTIN_ONLY = array('25' => 'Daman and Diu', '28' => 'Andhra Pradesh', '97' => 'Other Territory');

    /** @var array<string,string> two-letter codes, old ones included => code */
    private const LETTERS = array(
        'jk' => '01', 'hp' => '02', 'pb' => '03', 'ch' => '04', 'uk' => '05', 'ut' => '05', 'ua' => '05',
        'hr' => '06', 'dl' => '07', 'rj' => '08', 'up' => '09', 'br' => '10', 'sk' => '11', 'ar' => '12',
        'nl' => '13', 'mn' => '14', 'mz' => '15', 'tr' => '16', 'ml' => '17', 'as' => '18', 'wb' => '19',
        'jh' => '20', 'od' => '21', 'or' => '21', 'cg' => '22', 'ct' => '22', 'mp' => '23', 'gj' => '24',
        'dh' => '26', 'dn' => '26', 'dd' => '26', 'mh' => '27', 'ka' => '29', 'ga' => '30', 'ld' => '31',
        'kl' => '32', 'tn' => '33', 'py' => '34', 'an' => '35', 'ts' => '36', 'tg' => '36', 'ap' => '37',
        'ad' => '37', 'la' => '38',
    );

    /** @var array<string,string> other spellings => code */
    private const ALIASES = array(
        'nct of delhi' => '07', 'new delhi' => '07', 'national capital territory of delhi' => '07',
        'orissa' => '21', 'pondicherry' => '34', 'uttaranchal' => '05', 'chattisgarh' => '22',
        'dadra and nagar haveli' => '26', 'daman and diu' => '26', 'andaman and nicobar' => '35',
    );

    /**
     * The GST state code for a state name or its two letters, or null when it is not one of India's.
     */
    public static function code(string $name): ?string
    {
        $key = self::fold($name);
        if ($key === '') {
            return null;
        }
        $code = self::ALIASES[$key] ?? self::LETTERS[$key] ?? null;
        if ($code !== null) {
            return $code;
        }
        foreach (self::NAMES as $code => $label) {
            $code = (string) $code;
            if (self::fold($label) === $key) {
                return $code;
            }
        }

        return null;
    }

    /**
     * The name of a state code in a GSTIN, or null when there is no such code.
     */
    public static function gstinState(string $code): ?string
    {
        return self::NAMES[$code] ?? self::GSTIN_ONLY[$code] ?? null;
    }

    private static function fold(string $name): string
    {
        $name = mb_strtolower(str_replace('&', ' and ', $name), 'UTF-8');
        $name = (string) preg_replace('/[^a-z0-9]+/', ' ', $name);

        return trim($name);
    }
}
