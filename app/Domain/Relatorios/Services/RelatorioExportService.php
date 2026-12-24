<?php

declare(strict_types=1);

namespace App\Domain\Relatorios\Services;

use Carbon\CarbonImmutable;
use Dompdf\Dompdf;
use Dompdf\Options;
use Symfony\Component\HttpFoundation\Response;

final class RelatorioExportService
{
    /**
     * @param  list<string>  $cabecalhos
     * @param  list<array<int, scalar|null>>  $linhas
     */
    public function csv(string $nomeBase, array $cabecalhos, array $linhas): Response
    {
        $fh = fopen('php://temp', 'r+');
        if ($fh === false) {
            return new Response('Erro ao gerar CSV', 500);
        }
        fwrite($fh, "\xEF\xBB\xBF"); // BOM UTF-8
        fputcsv($fh, $cabecalhos, ';', '"', '');
        foreach ($linhas as $linha) {
            $normalizada = [];
            foreach ($linha as $valor) {
                if (is_float($valor)) {
                    $normalizada[] = number_format($valor, 2, ',', '.');
                } else {
                    $normalizada[] = $valor;
                }
            }
            fputcsv($fh, $normalizada, ';', '"', '');
        }
        rewind($fh);
        $conteudo = stream_get_contents($fh) ?: '';
        fclose($fh);

        $filename = $nomeBase.'_'.CarbonImmutable::now()->format('Ymd_His').'.csv';

        return new Response($conteudo, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'no-store',
        ]);
    }

    /**
     * @param  array<string, mixed>  $dados
     */
    public function pdf(string $view, array $dados, string $nomeBase, string $orientation = 'landscape'): Response
    {
        $html = view($view, $dados);

        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', $orientation);
        $dompdf->render();

        $filename = $nomeBase.'_'.CarbonImmutable::now()->format('Ymd_His').'.pdf';

        return new Response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'no-store',
        ]);
    }
}
