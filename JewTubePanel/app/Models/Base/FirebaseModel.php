<?php

namespace App\Models\Base;

use App\Services\Api\FirebaseFirestoreService;
use Illuminate\Support\Str;
use Illuminate\Pagination\LengthAwarePaginator;

abstract class FirebaseModel
{
    protected $collection;
    protected $firestore;
    protected $attributes = [];
    protected $fillable = [];
    protected $casts = [];
    public $id;

    public function __construct($attributes = [])
    {
        $this->firestore = new FirebaseFirestoreService();
        $this->fill($attributes);
    }

    public static function find($id)
    {
        $instance = new static();
        $document = $instance->firestore->getDocument($instance->collection, $id);

        if (!$document || empty($document)) {
            return null;
        }

        $document['id'] = $id;
        return new static($document);
    }

    public static function findOrFail($id)
    {
        $model = static::find($id);

        if (!$model) {
            abort(404, 'Model not found');
        }

        return $model;
    }

    public static function where($field, $operator, $value = null)
    {
        $instance = new static();

        if ($value === null) {
            $value = $operator;
            $operator = '==';
        }

        // Use the query method from FirestoreRestService
        $documents = $instance->firestore->query($instance->collection, [
            ['field' => $field, 'operator' => $operator, 'value' => $value]
        ]);

        $models = [];
        foreach ($documents as $data) {
            // ID is already set in _firestore_id from query/getDocuments
            $data['id'] = $data['_firestore_id'] ?? null;
            unset($data['_firestore_id']);
            $models[] = new static($data);
        }

        return collect($models);
    }

    public static function whereIn($field, array $values)
    {
        $instance = new static();
        $documents = $instance->firestore->query($instance->collection, [
            ['field' => $field, 'operator' => 'in', 'value' => $values]
        ]);

        $models = [];
        foreach ($documents as $data) {
            // ID is already set in _firestore_id from query/getDocuments
            $data['id'] = $data['_firestore_id'] ?? null;
            unset($data['_firestore_id']);
            $models[] = new static($data);
        }

        return collect($models);
    }

    public static function orderBy($field, $direction = 'asc')
    {
        // For simplicity, we'll fetch all and sort in PHP
        // In production, you'd want to implement proper Firestore ordering
        $instance = new static();
        $documents = $instance->firestore->getDocuments($instance->collection);

        $models = [];
        foreach ($documents as $data) {
            // ID is already set in _firestore_id from getDocuments
            $data['id'] = $data['_firestore_id'] ?? null;
            unset($data['_firestore_id']);
            $models[] = new static($data);
        }

        $collection = collect($models);

        if ($direction === 'desc') {
            return $collection->sortByDesc($field);
        }

        return $collection->sortBy($field);
    }

    public static function visible()
    {
        $instance = new static();
        $documents = $instance->firestore->getDocuments($instance->collection);

        $models = [];
        foreach ($documents as $data) {
            // Check visibility conditions
            if (
                (!isset($data['isApproved']) || $data['isApproved'] === true) &&
                (!isset($data['isPrivate']) || $data['isPrivate'] === false) &&
                (!isset($data['isDeleted']) || $data['isDeleted'] === false)
            ) {
                // ID is already set in _firestore_id from getDocuments
                $data['id'] = $data['_firestore_id'] ?? null;
                unset($data['_firestore_id']);
                $models[] = new static($data);
            }
        }

        return collect($models);
    }

    public static function all()
    {
        $instance = new static();
        $documents = $instance->firestore->getDocuments($instance->collection);

        $models = [];
        foreach ($documents as $data) {
            // ID is already set in _firestore_id from getDocuments
            $data['id'] = $data['_firestore_id'] ?? null;
            unset($data['_firestore_id']);
            $models[] = new static($data);
        }

        return collect($models);
    }

    public static function paginate($perPage = 15)
    {
        $instance = new static();
        $page = request()->get('page', 1);

        // Get all documents (in production, implement proper pagination)
        $documents = $instance->firestore->getDocuments($instance->collection);

        $models = [];
        foreach ($documents as $data) {
            // ID is already set in _firestore_id from getDocuments
            $data['id'] = $data['_firestore_id'] ?? null;
            unset($data['_firestore_id']);
            $models[] = new static($data);
        }

        $collection = collect($models);

        // Manual pagination
        $total = $collection->count();
        $items = $collection->slice(($page - 1) * $perPage, $perPage);

        return new LengthAwarePaginator(
            $items,
            $total,
            $perPage,
            $page,
            ['path' => request()->url()]
        );
    }

    public static function create(array $attributes)
    {
        $instance = new static($attributes);
        $instance->save();
        return $instance;
    }

    public static function firstOrCreate(array $search, array $attributes = [])
    {
        // Search for existing document
        $instance = new static();
        $documents = $instance->firestore->getDocuments($instance->collection);

        foreach ($documents as $data) {
            $match = true;
            foreach ($search as $field => $value) {
                if (!isset($data[$field]) || $data[$field] != $value) {
                    $match = false;
                    break;
                }
            }
            if ($match) {
                // ID is already set in _firestore_id from getDocuments
                $data['id'] = $data['_firestore_id'] ?? null;
                unset($data['_firestore_id']);
                return new static($data);
            }
        }

        // Create new if not found
        return static::create(array_merge($search, $attributes));
    }

    public function save()
    {
        $data = $this->attributes;

        if ($this->id) {
            // Update existing document - include id field in the document
            $data['id'] = $this->id;
            $this->firestore->setDocument($this->collection, $this->id, $data);
        } else {
            // Create new document
            $result = $this->firestore->addDocument($this->collection, $data);
            $this->id = $result['id'];
            // Save again to add the id field to the document
            $data['id'] = $this->id;
            $this->firestore->setDocument($this->collection, $this->id, $data);
        }

        return true;
    }

    public function update(array $attributes)
    {
        $this->fill($attributes);
        return $this->save();
    }

    public function delete()
    {
        if ($this->id) {
            return $this->firestore->deleteDocument($this->collection, $this->id);
        }
        return false;
    }

    public function fill(array $attributes)
    {
        foreach ($attributes as $key => $value) {
            if ($key === 'id') {
                $this->id = $value;
            } else {
                $this->setAttribute($key, $value);
            }
        }
        return $this;
    }

    public function setAttribute($key, $value)
    {
        $this->attributes[$key] = $value;
    }

    public function getAttribute($key)
    {
        return $this->attributes[$key] ?? null;
    }

    public function __get($key)
    {
        return $this->getAttribute($key);
    }

    public function __set($key, $value)
    {
        $this->setAttribute($key, $value);
    }

    public function __isset($key)
    {
        return isset($this->attributes[$key]);
    }

    public function increment($field, $amount = 1)
    {
        $currentValue = $this->getAttribute($field) ?? 0;
        $this->setAttribute($field, $currentValue + $amount);
        return $this;
    }

    public function decrement($field, $amount = 1)
    {
        $currentValue = $this->getAttribute($field) ?? 0;
        $this->setAttribute($field, max(0, $currentValue - $amount));
        return $this;
    }

    public function belongsTo($related, $foreignKey, $ownerKey = 'id')
    {
        $relatedModel = new $related();
        return $related::find($this->getAttribute($foreignKey));
    }

    public function hasMany($related, $foreignKey, $localKey = 'id')
    {
        return $related::where($foreignKey, '==', $this->$localKey);
    }

    public function toArray()
    {
        $array = [];

        foreach ($this->attributes as $key => $value) {
            // Convert DateTime/Carbon to ISO 8601 string for cross-platform compatibility (Flutter)
            if ($value instanceof \DateTime || $value instanceof \Carbon\Carbon) {
                $array[$key] = $value->format('Y-m-d\TH:i:s.u\Z');
            } else {
                $array[$key] = $value;
            }
        }

        $array['id'] = $this->id;
        return $array;
    }

    public function pluck($field)
    {
        $values = [];
        foreach ($this->attributes as $item) {
            if (is_array($item) && isset($item[$field])) {
                $values[] = $item[$field];
            }
        }
        return collect($values);
    }

    /**
     * Get visible documents with limit and offset (optimized for pagination)
     *
     * @param int $limit Maximum number of documents to fetch
     * @param int $offset Number of documents to skip
     * @return \Illuminate\Support\Collection
     */
    public static function visibleLimited($limit = 12, $offset = 0)
    {
        $instance = new static();

        // Use queryLimited for efficient pagination
        $documents = $instance->firestore->queryLimited($instance->collection, [
            'conditions' => [
                ['field' => 'isApproved', 'op' => 'EQUAL', 'value' => true],
                ['field' => 'isPrivate', 'op' => 'EQUAL', 'value' => false],
                ['field' => 'isDeleted', 'op' => 'EQUAL', 'value' => false],
            ],
            'limit' => $limit,
            'offset' => $offset,
            'orderBy' => 'uploadTime',
            'direction' => 'DESCENDING'
        ]);

        $models = [];
        foreach ($documents as $data) {
            $data['id'] = $data['_firestore_id'] ?? null;
            unset($data['_firestore_id']);
            $models[] = new static($data);
        }

        return collect($models);
    }

    /**
     * Get all documents with limit and offset (optimized for pagination)
     *
     * @param int $limit Maximum number of documents to fetch
     * @param int $offset Number of documents to skip
     * @param string $orderBy Field to order by
     * @param string $direction 'ASCENDING' or 'DESCENDING'
     * @return \Illuminate\Support\Collection
     */
    public static function allLimited($limit = 50, $offset = 0, $orderBy = 'id', $direction = 'DESCENDING')
    {
        $instance = new static();

        // Use queryLimited for efficient pagination
        $documents = $instance->firestore->queryLimited($instance->collection, [
            'limit' => $limit,
            'offset' => $offset,
            'orderBy' => $orderBy,
            'direction' => $direction
        ]);

        $models = [];
        foreach ($documents as $data) {
            $data['id'] = $data['_firestore_id'] ?? null;
            unset($data['_firestore_id']);
            $models[] = new static($data);
        }

        return collect($models);
    }

    /**
     * Count documents efficiently (with optional conditions)
     *
     * Note: Firestore doesn't have native count - this still needs optimization
     * For production, consider maintaining counters in a separate document
     *
     * @param array $conditions Optional where conditions
     * @return int
     */
    public static function count(array $conditions = [])
    {
        $instance = new static();

        if (empty($conditions)) {
            // For full collection count, we still need to fetch all IDs
            // TODO: Implement counter documents for better performance
            $documents = $instance->firestore->getDocuments($instance->collection);
            return count($documents);
        } else {
            $documents = $instance->firestore->query($instance->collection, $conditions);
            return count($documents);
        }
    }
}