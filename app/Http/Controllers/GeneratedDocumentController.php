<?php

namespace App\Http\Controllers;

use App\Models\GeneratedDocument;
use App\Services\PrivateFileService;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GeneratedDocumentController extends Controller
{
    private const SUPPORTED_ENTITIES = [
        GeneratedDocument::ENTITY_PURCHASE_REQUEST,
        GeneratedDocument::ENTITY_BUDGET,
        GeneratedDocument::ENTITY_LHSTP,
    ];

    /**
     * Download a generated document through an authorized route.
     */
    public function __invoke(GeneratedDocument $document, PrivateFileService $files): StreamedResponse
    {
        abort_unless(in_array($document->entity_type, self::SUPPORTED_ENTITIES, true), 404);

        return $files->download($document->storage_path, $document->original_filename);
    }

    public function previewLhstpPdf(GeneratedDocument $document, PrivateFileService $files): StreamedResponse
    {
        abort_unless($document->entity_type === GeneratedDocument::ENTITY_LHSTP, 404);

        return $this->previewPdf($document, $files);
    }

    public function previewPdf(GeneratedDocument $document, PrivateFileService $files): StreamedResponse
    {
        abort_unless(
            $document->document_format === GeneratedDocument::FORMAT_PDF
                && in_array($document->entity_type, self::SUPPORTED_ENTITIES, true),
            404,
        );

        return $files->preview($document->storage_path, $document->original_filename);
    }
}
