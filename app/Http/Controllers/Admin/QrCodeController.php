<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\Writer\Result\ResultInterface;

class QrCodeController extends Controller
{
    public function index()
    {
        $baseUrl = $this->baseUrl();
        $registrationUrl = $this->registrationUrl();

        return view('admin.qrcode.index', [
            'appMode' => app()->environment('production') ? 'Production' : 'Development',
            'baseUrl' => $baseUrl,
            'registrationUrl' => $registrationUrl,
            'qrDataUri' => $this->pngDataUri($registrationUrl),
        ]);
    }

    public function png()
    {
        $registrationUrl = $this->registrationUrl();
        $result = $this->pngResult($registrationUrl);

        return response($result->getString(), 200, [
            'Content-Type' => $result->getMimeType(),
            'Content-Disposition' => 'attachment; filename=qr-code-antrian.png',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    private function registrationUrl(): string
    {
        return $this->baseUrl().'/antrian';
    }

    private function baseUrl(): string
    {
        $baseUrl = config('app.url');

        return rtrim($baseUrl, '/');
    }

    private function qrCode(string $url): QrCode
    {
        return new QrCode(
            data: $url,
            encoding: new Encoding('UTF-8'),
            errorCorrectionLevel: ErrorCorrectionLevel::High,
            size: 420,
            margin: 18,
            roundBlockSizeMode: RoundBlockSizeMode::Margin,
        );
    }

    private function pngResult(string $url): ResultInterface
    {
        return (new PngWriter())->write($this->qrCode($url));
    }

    private function pngDataUri(string $url): string
    {
        $result = $this->pngResult($url);

        return 'data:'.$result->getMimeType().';base64,'.base64_encode($result->getString());
    }
}
