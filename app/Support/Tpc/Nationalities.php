<?php

namespace App\Support\Tpc;

/**
 * Nationalities a foreign nurse may have. The same passport number is recognised by its country, so every country has
 * one fixed spelling here, and Malaysia is left out.
 */
class Nationalities
{
    private const COUNTRIES = [
        'Afghanistan', 'Afrika Selatan', 'Albania', 'Algeria', 'Amerika Syarikat', 'Andorra',
        'Angola', 'Antigua dan Barbuda', 'Arab Saudi', 'Argentina', 'Armenia', 'Australia',
        'Austria', 'Azerbaijan', 'Bahamas', 'Bahrain', 'Bangladesh', 'Barbados',
        'Belanda', 'Belarus', 'Belgium', 'Belize', 'Benin', 'Bhutan',
        'Bolivia', 'Bosnia dan Herzegovina', 'Botswana', 'Brazil', 'Brunei', 'Bulgaria',
        'Burkina Faso', 'Burundi', 'Cameroon', 'Cape Verde', 'Chad', 'Chile',
        'China', 'Colombia', 'Comoros', 'Congo - Brazzaville', 'Congo - Kinshasa', 'Costa Rica',
        'Croatia', 'Cuba', 'Cyprus', 'Czechia', 'Denmark', 'Djibouti',
        'Dominica', 'Ecuador', 'El Salvador', 'Emiriah Arab Bersatu', 'Eritrea', 'Estonia',
        'Eswatini', 'Ethiopia', 'Fiji', 'Filipina', 'Finland', 'Gabon',
        'Gambia', 'Georgia', 'Ghana', 'Greece', 'Grenada', 'Guatemala',
        'Guinea', 'Guinea Bissau', 'Guinea Khatulistiwa', 'Guyana', 'Haiti', 'Honduras',
        'Hong Kong', 'Hungary', 'Iceland', 'India', 'Indonesia', 'Iran',
        'Iraq', 'Ireland', 'Israel', 'Itali', 'Ivory Coast', 'Jamaica',
        'Jepun', 'Jerman', 'Jordan', 'Kanada', 'Kazakhstan', 'Kemboja',
        'Kenya', 'Kepulauan Marshall', 'Kepulauan Solomon', 'Kiribati', 'Korea Selatan', 'Korea Utara',
        'Kosovo', 'Kota Vatican', 'Kuwait', 'Kyrgyzstan', 'Laos', 'Latvia',
        'Lesotho', 'Liberia', 'Libya', 'Liechtenstein', 'Lithuania', 'Lubnan',
        'Luxembourg', 'Macau', 'Macedonia Utara', 'Madagaskar', 'Maghribi', 'Malawi',
        'Maldives', 'Mali', 'Malta', 'Mauritania', 'Mauritius', 'Mesir',
        'Mexico', 'Micronesia', 'Moldova', 'Monaco', 'Mongolia', 'Montenegro',
        'Mozambique', 'Myanmar', 'Namibia', 'Nauru', 'Nepal', 'New Zealand',
        'Nicaragua', 'Niger', 'Nigeria', 'Norway', 'Oman', 'Pakistan',
        'Palau', 'Palestin', 'Panama', 'Papua New Guinea', 'Paraguay', 'Perancis',
        'Peru', 'Poland', 'Portugal', 'Qatar', 'Republik Afrika Tengah', 'Republik Dominica',
        'Romania', 'Rusia', 'Rwanda', 'Saint Kitts dan Nevis', 'Saint Lucia', 'Saint Vincent dan Grenadines',
        'Samoa', 'San Marino', 'Sao Tome dan Principe', 'Senegal', 'Sepanyol', 'Serbia',
        'Seychelles', 'Sierra Leone', 'Singapura', 'Slovakia', 'Slovenia', 'Somalia',
        'Sri Lanka', 'Sudan', 'Sudan Selatan', 'Surinam', 'Sweden', 'Switzerland',
        'Syria', 'Taiwan', 'Tajikistan', 'Tanzania', 'Thailand', 'Timor-Leste',
        'Togo', 'Tonga', 'Trinidad dan Tobago', 'Tunisia', 'Turkiye', 'Turkmenistan',
        'Tuvalu', 'Uganda', 'Ukraine', 'United Kingdom', 'Uruguay', 'Uzbekistan',
        'Vanuatu', 'Venezuela', 'Vietnam', 'Yaman', 'Zambia', 'Zimbabwe',
    ];

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return array_combine(self::COUNTRIES, self::COUNTRIES);
    }
}
