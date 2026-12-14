<?php

namespace App\Exports\Gwf;

use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;

/**
 * The look of the file of the company for the GWF template (H59), the report of week 43 of MAERSK JALAN 643N: its
 * colors, its fonts, its borders and its logo, shared by the four sheets.
 */
final class GwfStyle
{
    /**
     * The font of the file.
     */
    public const string FONT = 'Aptos Narrow';

    /**
     * The blue of the titles of the columns of CERTIFICACIÓN and ACONDICIONAMIENTO.
     */
    public const string BLUE = '156082';

    /**
     * The navy of the titles and the total of Resumen.
     */
    public const string NAVY = '002060';

    /**
     * The light blue of the columns of the unit in CHECK POINT.
     */
    public const string LIGHT_BLUE = '00B0F0';

    /**
     * The orange of the date and the hours of the checkpoint in CHECK POINT.
     */
    public const string ORANGE = 'AF5525';

    /**
     * The purple of the devices in CHECK POINT.
     */
    public const string PURPLE = 'A02B93';

    /**
     * The yellow of the date of the inspection and of the devices the reinspection changed.
     */
    public const string YELLOW = 'FFFF00';

    public const string WHITE = 'FFFFFF';

    public const string BLACK = '000000';

    public const string RED = 'FF0000';

    /**
     * The height of the logo, in pixels.
     */
    private const int LOGO_HEIGHT = 80;

    /**
     * Get the logo of Grupo Macromar, at the top left corner.
     */
    public static function logo(): Drawing
    {
        $drawing = new Drawing;
        $drawing->setName('Grupo Macromar');
        $drawing->setDescription('Grupo Macromar');
        $drawing->setPath(public_path('images/grupo-macromar-logo.png'));
        $drawing->setHeight(self::LOGO_HEIGHT);
        $drawing->setCoordinates('A1');
        $drawing->setOffsetX(6);
        $drawing->setOffsetY(4);

        return $drawing;
    }

    /**
     * Get the style of the title of a sheet: bold, centered and in as many lines as it has.
     *
     * @return array<string, mixed>
     */
    public static function title(int $size = 11): array
    {
        return [
            'font' => ['bold' => true, 'size' => $size],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
        ];
    }

    /**
     * Get the style of the title of a column: bold, centered, wrapped, with its fill and a thin border.
     *
     * @return array<string, mixed>
     */
    public static function heading(string $fill, string $fontColor = self::WHITE): array
    {
        return [
            'font' => ['bold' => true, 'color' => ['rgb' => $fontColor]],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $fill]],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::BLACK]]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
        ];
    }

    /**
     * Get the style of the cells of the units: centered, with a thin border.
     *
     * @return array<string, mixed>
     */
    public static function body(): array
    {
        return [
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::BLACK]]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ];
    }

    /**
     * Get the fill of a highlighted cell.
     *
     * @return array<string, mixed>
     */
    public static function highlight(string $fill = self::YELLOW): array
    {
        return ['fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $fill]]];
    }
}
