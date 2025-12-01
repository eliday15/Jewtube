<?php

namespace App\Services\Api;

use Illuminate\Support\Facades\Log;

class FirebaseFirestoreService extends FirestoreRestService
{
    // This class extends FirestoreRestService which uses REST API
    // No gRPC dependency required!
    
    public function __construct()
    {
        parent::__construct();
        Log::info('FirebaseFirestoreService initialized with REST API');
    }

    /**
     * Add a document to a collection (wrapper for compatibility)
     */
    public function addDocument(string $collection, array $data): array
    {
        $id = $this->generateId($collection);
        $this->setDocument($collection, $id, $data);
        return ['id' => $id];
    }

    /**
     * Delete a document (wrapper for compatibility)
     */
    public function deleteDocument(string $collection, string $documentId): bool
    {
        return parent::deleteDocument($collection, $documentId);
    }

    /**
     * Update document (convert format for compatibility)
     */
    public function updateDocument(string $collection, string $documentId, array $data): bool
    {
        // If data is in the old format [[path, value], ...], convert it
        if (isset($data[0]) && is_array($data[0]) && count($data[0]) === 2) {
            // Old format: array of [path, value] pairs
            $updates = [];
            foreach ($data as $item) {
                $updates[] = [
                    'path' => $item[0] ?? $item['path'],
                    'value' => $item[1] ?? $item['value']
                ];
            }
            return parent::updateDocument($collection, $documentId, $updates);
        } else {
            // New format or simple key-value pairs
            $updates = [];
            foreach ($data as $key => $value) {
                $updates[] = [
                    'path' => $key,
                    'value' => $value
                ];
            }
            return parent::updateDocument($collection, $documentId, $updates);
        }
    }

    /**
     * Query documents (wrapper for compatibility)
     */
    public function query(string $collection, array $conditions = []): array
    {
        // For now, just get all documents and filter in memory
        // In production, implement proper Firestore structured queries
        $allDocuments = $this->getDocuments($collection);

        if (empty($conditions)) {
            return $allDocuments;
        }

        $filtered = [];
        foreach ($allDocuments as $doc) {
            $match = true;
            foreach ($conditions as $condition) {
                $field = $condition['field'] ?? '';
                $operator = $condition['operator'] ?? '==';
                $value = $condition['value'] ?? null;

                $fieldValue = $doc[$field] ?? null;

                switch ($operator) {
                    case '==':
                        if ($fieldValue != $value) {
                            $match = false;
                        }
                        break;
                    case 'in':
                        if (!in_array($fieldValue, (array)$value)) {
                            $match = false;
                        }
                        break;
                    case '>=':
                        if ($fieldValue < $value) {
                            $match = false;
                        }
                        break;
                    case '<=':
                        if ($fieldValue > $value) {
                            $match = false;
                        }
                        break;
                    case '>':
                        if ($fieldValue <= $value) {
                            $match = false;
                        }
                        break;
                    case '<':
                        if ($fieldValue >= $value) {
                            $match = false;
                        }
                        break;
                }

                if (!$match) {
                    break;
                }
            }

            if ($match) {
                $filtered[] = $doc;
            }
        }

        return $filtered;
    }
}