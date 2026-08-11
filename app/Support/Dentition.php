<?php

namespace App\Support;

class Dentition
{
    public const PERMANENT = 'permanent';

    public const DECIDUOUS = 'deciduous';

    public const SURFACES = ['vestibular', 'lingual', 'mesial', 'distal', 'oclusal'];

    public const STATUSES = ['healthy', 'planned', 'done'];

    /**
     * Cada arcada vai da linha média pra fora, na ordem em que o dentista enxerga a boca do
     * paciente à frente: o lado direito do paciente aparece à esquerda na tela.
     *
     * @return array{upper: array<int, array<int, string>>, lower: array<int, array<int, string>>}
     */
    public static function arches(string $dentition = self::PERMANENT): array
    {
        if ($dentition === self::DECIDUOUS) {
            return [
                'upper' => [
                    'right' => ['55', '54', '53', '52', '51'],
                    'left' => ['61', '62', '63', '64', '65'],
                ],
                'lower' => [
                    'right' => ['85', '84', '83', '82', '81'],
                    'left' => ['71', '72', '73', '74', '75'],
                ],
            ];
        }

        return [
            'upper' => [
                'right' => ['18', '17', '16', '15', '14', '13', '12', '11'],
                'left' => ['21', '22', '23', '24', '25', '26', '27', '28'],
            ],
            'lower' => [
                'right' => ['48', '47', '46', '45', '44', '43', '42', '41'],
                'left' => ['31', '32', '33', '34', '35', '36', '37', '38'],
            ],
        ];
    }

    /** @return array<int, string> */
    public static function teeth(string $dentition = self::PERMANENT): array
    {
        $arches = static::arches($dentition);

        return array_merge(
            $arches['upper']['right'],
            $arches['upper']['left'],
            $arches['lower']['right'],
            $arches['lower']['left'],
        );
    }

    /** Todos os dentes das duas dentições — é contra isso que a gravação é validada. */
    public static function allTeeth(): array
    {
        return array_merge(static::teeth(static::PERMANENT), static::teeth(static::DECIDUOUS));
    }

    public static function isValidTooth(?string $tooth): bool
    {
        return $tooth !== null && in_array($tooth, static::allTeeth(), true);
    }

    public static function isAnterior(string $tooth): bool
    {
        return in_array(substr($tooth, 1, 1), ['1', '2', '3'], true);
    }

    public static function toothType(string $tooth): string
    {
        $position = substr($tooth, 1, 1);
        $isDeciduous = in_array(substr($tooth, 0, 1), ['5', '6', '7', '8'], true);

        return match (true) {
            $position === '1', $position === '2' => 'incisor',
            $position === '3' => 'canine',
            in_array($position, ['4', '5'], true) => $isDeciduous ? 'molar' : 'premolar',
            default => 'molar',
        };
    }

    public static function surfaceLabel(string $surface, string $tooth): string
    {
        if ($surface === 'oclusal') {
            return static::isAnterior($tooth) ? 'Incisal' : 'Oclusal';
        }

        return match ($surface) {
            'vestibular' => 'Vestibular',
            'lingual' => 'Lingual/Palatina',
            'mesial' => 'Mesial',
            'distal' => 'Distal',
            default => ucfirst($surface),
        };
    }

    public static function statusLabel(string $status): string
    {
        return match ($status) {
            'planned' => 'A tratar',
            'done' => 'Tratado',
            'healthy' => 'Hígido',
            default => $status,
        };
    }
}
