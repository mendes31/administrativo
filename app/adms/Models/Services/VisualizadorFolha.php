<?php

declare(strict_types=1);

namespace App\adms\Models\Services;

class VisualizadorFolha
{
    public static function png(array $documento, string $usuario, string $marca, array $rodape = [], string $paginacao = '', string $marcaDagua = ''): string
    {
        if (!function_exists('imagecreatetruecolor')) {
            throw new \RuntimeException('O PHP precisa da extensão GD para montar a folha.');
        }

        $imagem = imagecreatetruecolor(900, 1200);
        $branco = imagecolorallocate($imagem, 255, 255, 255);
        $verde = imagecolorallocate($imagem, 31, 107, 69);
        $laranja = imagecolorallocate($imagem, 154, 61, 18);
        $cinza = imagecolorallocate($imagem, 80, 80, 80);
        imagefilledrectangle($imagem, 0, 0, 899, 1199, $branco);
        if ($marcaDagua !== '') {
            self::desenharMarca($imagem, $marcaDagua);
        }
        imagefilledrectangle($imagem, 0, 0, 899, 70, $verde);

        $linhas = [
            [40, 110, $verde, self::texto((string) ($documento['cod_doc'] ?? ''))],
            [40, 150, $cinza, self::texto((string) ($documento['name_doc'] ?? ''))],
            [40, 190, $cinza, self::texto('Versão ' . (string) ($documento['version'] ?? ''))],
            [40, 250, $laranja, self::texto($marca)],
            [40, 290, $cinza, self::texto('Aberto por ' . $usuario)],
            [40, 330, $cinza, self::texto('Folha gerada em ' . date('d/m/Y H:i:s'))],
            [40, 400, $cinza, self::texto('O arquivo original não é entregue a este computador.')],
        ];
        foreach ($linhas as [$x, $y, $cor, $texto]) {
            imagestring($imagem, 5, $x, $y, $texto, $cor);
        }

        if ($paginacao !== '') {
            imagestring($imagem, 5, 620, 40, self::texto($paginacao), imagecolorallocate($imagem, 255, 255, 255));
        }
        if ($rodape !== []) {
            $faixa = imagecolorallocate($imagem, 243, 243, 243);
            imagefilledrectangle($imagem, 0, 980, 899, 1199, $faixa);
            imagefilledrectangle($imagem, 0, 980, 899, 988, $verde);
            $y = 1010;
            foreach ($rodape as $linha) {
                imagestring($imagem, 5, 40, $y, self::texto((string) $linha), $cinza);
                $y += 24;
            }
            if ($paginacao !== '') {
                imagestring($imagem, 5, 620, 1010, self::texto($paginacao), $cinza);
            }
        }

        ob_start();
        imagepng($imagem);
        $png = ob_get_clean();
        imagedestroy($imagem);
        if (!is_string($png) || $png === '') {
            throw new \RuntimeException('Não foi possível montar a folha.');
        }

        return $png;
    }

    public static function compor(string $png, array $linhas, string $paginacao = '', string $marcaDagua = ''): string
    {
        $imagem = imagecreatefrompng($png);
        if ($imagem === false) {
            throw new \RuntimeException('Não foi possível ler a página do documento.');
        }
        if ($marcaDagua !== '') {
            self::marcarAbaixoDoTexto($imagem, $marcaDagua);
        }
        $largura = imagesx($imagem);
        $altura = imagesy($imagem);
        $faixa = imagecolorallocate($imagem, 255, 255, 255);
        $texto = imagecolorallocate($imagem, 40, 40, 40);
        $verde = imagecolorallocate($imagem, 31, 107, 69);
        $alturaFaixa = 28 + ((count($linhas) + ($paginacao !== '' ? 1 : 0)) * 22);
        imagefilledrectangle($imagem, 0, $altura - $alturaFaixa, $largura - 1, $altura - 1, $faixa);
        imagefilledrectangle($imagem, 0, $altura - $alturaFaixa, $largura - 1, $altura - $alturaFaixa + 6, $verde);
        $fonte = 'C:\\Windows\\Fonts\\arial.ttf';
        $y = $altura - $alturaFaixa + 24;
        foreach ($linhas as $linha) {
            $valor = (string) $linha;
            if (function_exists('imagettftext') && is_file($fonte)) {
                imagettftext($imagem, 12, 0, 24, $y, $texto, $fonte, $valor);
            } else {
                imagestring($imagem, 5, 24, $y - 14, self::texto($valor), $texto);
            }
            $y += 22;
        }
        if ($paginacao !== '' && function_exists('imagettftext') && is_file($fonte)) {
            $caixa = imagettfbbox(14, 0, $fonte, $paginacao);
            $larguraTexto = is_array($caixa) ? (int) abs($caixa[2] - $caixa[0]) : 160;
            imagettftext($imagem, 14, 0, max(24, $largura - $larguraTexto - 24), $y, $texto, $fonte, $paginacao);
        } elseif ($paginacao !== '') {
            imagestring($imagem, 5, max(24, $largura - 180), $y - 14, self::texto($paginacao), $texto);
        }
        ob_start();
        imagepng($imagem);
        $saida = ob_get_clean();
        imagedestroy($imagem);
        if (!is_string($saida) || $saida === '') {
            throw new \RuntimeException('Não foi possível montar a página.');
        }

        return $saida;
    }

    private static function marcarAbaixoDoTexto($imagem, string $frase): void
    {
        $largura = imagesx($imagem);
        $altura = imagesy($imagem);
        $camada = imagecreatetruecolor($largura, $altura);
        $branco = imagecolorallocate($camada, 255, 255, 255);
        imagefilledrectangle($camada, 0, 0, $largura - 1, $altura - 1, $branco);
        self::desenharMarca($camada, $frase);
        for ($y = 0; $y < $altura; $y++) {
            for ($x = 0; $x < $largura; $x++) {
                $cor = imagecolorat($imagem, $x, $y);
                $vermelho = ($cor >> 16) & 255;
                $verde = ($cor >> 8) & 255;
                $azul = $cor & 255;
                if ($vermelho < 250 || $verde < 250 || $azul < 250) {
                    imagesetpixel($camada, $x, $y, $cor);
                }
            }
        }
        imagecopy($imagem, $camada, 0, 0, 0, 0, $largura, $altura);
        imagedestroy($camada);
    }

    private static function desenharMarca($imagem, string $frase): void
    {
        $fonte = is_file('C:\\Windows\\Fonts\\arialbd.ttf')
            ? 'C:\\Windows\\Fonts\\arialbd.ttf'
            : 'C:\\Windows\\Fonts\\arial.ttf';
        if (!function_exists('imagettftext') || !is_file($fonte)) {
            return;
        }
        $largura = imagesx($imagem);
        $altura = imagesy($imagem);
        $angulo = 55.0;
        $tamanho = (int) max(48, min(92, round($largura / 16)));
        $caixa = imagettfbbox($tamanho, $angulo, $fonte, $frase);
        if (!is_array($caixa)) {
            return;
        }
        $minX = min($caixa[0], $caixa[2], $caixa[4], $caixa[6]);
        $maxX = max($caixa[0], $caixa[2], $caixa[4], $caixa[6]);
        $minY = min($caixa[1], $caixa[3], $caixa[5], $caixa[7]);
        $maxY = max($caixa[1], $caixa[3], $caixa[5], $caixa[7]);
        $x = (int) round(($largura - ($maxX - $minX)) / 2 - $minX);
        $y = (int) round(($altura - ($maxY - $minY)) / 2 - $minY);
        $cinza = imagecolorallocate($imagem, 176, 176, 176);
        imagettftext($imagem, $tamanho, $angulo, $x, $y, $cinza, $fonte, $frase);
    }

    private static function texto(string $valor): string
    {
        $limpo = iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $valor);
        $limpo = is_string($limpo) ? $limpo : $valor;

        return substr($limpo, 0, 90);
    }
}
