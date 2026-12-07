<?php

declare(strict_types=1);

namespace App\Module\Ajax;

use App\Http\JsonResponse;
use App\Http\Request;
use App\Http\Response;
use App\Repository\MunicipalityRepository;

final class AjaxController
{
    public function __construct(
        private readonly MunicipalityRepository $municipalities,
    ) {
    }

    public function handle(Request $request, string $action): Response
    {
        return match ($action) {
            'municipalities' => $this->municipalities($request),
            default => new JsonResponse([], 404),
        };
    }

    private function municipalities(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $rows = $this->municipalities->autocomplete($q);

        $out = [];
        foreach ($rows as $r) {
            $out[] = [
                'id' => $r['id'],
                'code' => $r['code'],
                'value' => $r['name'],
                'label' => $r['name'] . ' (okres ' . $r['district'] . ')',
            ];
        }

        return new JsonResponse($out);
    }
}