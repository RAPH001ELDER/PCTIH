<?php
declare(strict_types=1);

use Google\Auth\Credentials\ServiceAccountCredentials;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ClientException;
use Psr\Http\Message\ResponseInterface;

final class FirestoreRestClient
{
    private const SCOPE = 'https://www.googleapis.com/auth/datastore';
    private const PAGE_SIZE = 1000;

    private Client $http;
    private ServiceAccountCredentials $credentials;
    private string $documentsUrl;
    private ?string $accessToken = null;
    private int $accessTokenExpiresAt = 0;

    public function __construct(array $serviceAccount)
    {
        $projectId = $serviceAccount['project_id'] ?? null;
        if (!is_string($projectId) || $projectId === '') {
            throw new InvalidArgumentException('Firebase service-account project_id is required.');
        }

        $this->documentsUrl = 'https://firestore.googleapis.com/v1/projects/'
            . rawurlencode($projectId)
            . '/databases/(default)/documents';
        $this->credentials = new ServiceAccountCredentials([self::SCOPE], $serviceAccount);
        $this->http = new Client([
            'connect_timeout' => 5,
            'timeout' => 15,
        ]);
    }

    public function get(string $collection, string $documentId): ?array
    {
        try {
            $response = $this->request('GET', $this->documentUrl($collection, $documentId));
        } catch (ClientException $exception) {
            if ($exception->getResponse()?->getStatusCode() === 404) {
                return null;
            }
            throw $exception;
        }

        return $this->decodeDocument(json_decode((string)$response->getBody(), true, 512, JSON_THROW_ON_ERROR));
    }

    public function all(string $collection): array
    {
        $documents = [];
        $pageToken = null;

        do {
            $options = ['query' => ['pageSize' => self::PAGE_SIZE]];
            if ($pageToken !== null) {
                $options['query']['pageToken'] = $pageToken;
            }
            $response = $this->request('GET', $this->collectionUrl($collection), null, $options);
            $payload = json_decode((string)$response->getBody(), true, 512, JSON_THROW_ON_ERROR);
            foreach ($payload['documents'] ?? [] as $document) {
                $documents[] = $this->decodeDocument($document);
            }
            $pageToken = $payload['nextPageToken'] ?? null;
        } while (is_string($pageToken) && $pageToken !== '');

        return $documents;
    }

    public function query(
        string $collection,
        array $filters = [],
        array $orderBy = [],
        ?int $limit = null
    ): array {
        $this->collectionUrl($collection);
        $structuredQuery = ['from' => [['collectionId' => $collection]]];
        if ($filters !== []) {
            $fieldFilters = [];
            foreach ($filters as $field => $value) {
                if (!is_string($field) || !preg_match('/^[A-Za-z][A-Za-z0-9_]*$/', $field)) {
                    throw new InvalidArgumentException('Firestore query field names must be simple identifiers.');
                }
                $fieldFilters[] = [
                    'fieldFilter' => [
                        'field' => ['fieldPath' => $field],
                        'op' => 'EQUAL',
                        'value' => self::encodeValue($value),
                    ],
                ];
            }
            $structuredQuery['where'] = count($fieldFilters) === 1
                ? $fieldFilters[0]
                : ['compositeFilter' => ['op' => 'AND', 'filters' => $fieldFilters]];
        }

        foreach ($orderBy as $field => $direction) {
            if (
                !is_string($field)
                || !preg_match('/^[A-Za-z][A-Za-z0-9_]*$/', $field)
                || !in_array($direction, ['ASCENDING', 'DESCENDING'], true)
            ) {
                throw new InvalidArgumentException('Firestore order fields or direction are invalid.');
            }
            $structuredQuery['orderBy'][] = [
                'field' => ['fieldPath' => $field],
                'direction' => $direction,
            ];
        }

        if ($limit !== null) {
            if ($limit < 1) {
                throw new InvalidArgumentException('Firestore query limit must be positive.');
            }
            $structuredQuery['limit'] = $limit;
        }

        $response = $this->request('POST', $this->documentsUrl . ':runQuery', [
            'structuredQuery' => $structuredQuery,
        ]);
        $results = json_decode((string)$response->getBody(), true, 512, JSON_THROW_ON_ERROR);
        $documents = [];
        foreach ($results as $result) {
            if (isset($result['document']) && is_array($result['document'])) {
                $documents[] = $this->decodeDocument($result['document']);
            }
        }

        return $documents;
    }

    public function create(string $collection, array $fields): string
    {
        $documentId = bin2hex(random_bytes(16));
        $this->set($collection, $documentId, ['id' => $documentId] + $fields);
        return $documentId;
    }

    public function add(string $collection, array $fields): string
    {
        $response = $this->request('POST', $this->collectionUrl($collection), [
            'fields' => self::encodeFields($fields),
        ]);
        $document = json_decode((string)$response->getBody(), true, 512, JSON_THROW_ON_ERROR);
        $name = $document['name'] ?? null;
        if (!is_string($name)) {
            throw new RuntimeException('Firestore did not return the created document name.');
        }

        return rawurldecode(basename($name));
    }

    public function set(string $collection, string $documentId, array $fields): void
    {
        $this->request('PATCH', $this->documentUrl($collection, $documentId), [
            'fields' => self::encodeFields($fields),
        ]);
    }

    public function update(string $collection, string $documentId, array $fields): void
    {
        if ($fields === []) {
            return;
        }

        foreach (array_keys($fields) as $field) {
            if (!is_string($field) || !preg_match('/^[A-Za-z][A-Za-z0-9_]*$/', $field)) {
                throw new InvalidArgumentException('Firestore field names must be simple identifiers.');
            }
        }

        $query = implode('&', array_map(
            static fn(string $field): string => 'updateMask.fieldPaths=' . rawurlencode($field),
            array_keys($fields)
        ));
        $url = $this->documentUrl($collection, $documentId) . '?' . $query;
        $this->request('PATCH', $url, ['fields' => self::encodeFields($fields)]);
    }

    public function delete(string $collection, string $documentId): void
    {
        try {
            $this->request('DELETE', $this->documentUrl($collection, $documentId));
        } catch (ClientException $exception) {
            if ($exception->getResponse()?->getStatusCode() === 404) {
                return;
            }
            throw $exception;
        }
    }

    public static function encodeFields(array $fields): array
    {
        $encoded = [];
        foreach ($fields as $name => $value) {
            $encoded[(string)$name] = self::encodeValue($value);
        }
        return $encoded;
    }

    public static function decodeFields(array $fields): array
    {
        $decoded = [];
        foreach ($fields as $name => $value) {
            $decoded[$name] = self::decodeValue($value);
        }
        return $decoded;
    }

    private function request(string $method, string $url, ?array $json = null, array $options = []): ResponseInterface
    {
        $options['headers'] = array_merge($options['headers'] ?? [], [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer ' . $this->accessToken(),
        ]);
        if ($json !== null) {
            $options['json'] = $json;
        }

        $response = $this->http->request($method, $url, $options);
        return $response;
    }

    private function accessToken(): string
    {
        if ($this->accessToken !== null && $this->accessTokenExpiresAt > time() + 30) {
            return $this->accessToken;
        }

        $token = $this->credentials->fetchAuthToken();
        $accessToken = $token['access_token'] ?? null;
        if (!is_string($accessToken) || $accessToken === '') {
            throw new RuntimeException('Google did not return a Firestore access token.');
        }

        $this->accessToken = $accessToken;
        $this->accessTokenExpiresAt = time() + (int)($token['expires_in'] ?? 3600);
        return $this->accessToken;
    }

    private function collectionUrl(string $collection): string
    {
        if (!preg_match('/^[A-Za-z][A-Za-z0-9_]*$/', $collection)) {
            throw new InvalidArgumentException('Firestore collection names must be simple identifiers.');
        }

        return $this->documentsUrl . '/' . rawurlencode($collection);
    }

    private function documentUrl(string $collection, string $documentId): string
    {
        if ($documentId === '' || strlen($documentId) > 1500 || str_contains($documentId, '/')) {
            throw new InvalidArgumentException('Firestore document IDs must be non-empty and cannot contain slashes.');
        }

        return $this->collectionUrl($collection) . '/' . rawurlencode($documentId);
    }

    private function decodeDocument(array $document): array
    {
        $name = $document['name'] ?? '';
        $id = is_string($name) ? rawurldecode(basename($name)) : '';
        return ['id' => $id] + self::decodeFields($document['fields'] ?? []);
    }

    private static function encodeValue(mixed $value): array
    {
        if ($value === null) {
            return ['nullValue' => null];
        }
        if (is_bool($value)) {
            return ['booleanValue' => $value];
        }
        if (is_int($value)) {
            return ['integerValue' => (string)$value];
        }
        if (is_float($value)) {
            return ['doubleValue' => $value];
        }
        if (is_array($value)) {
            if (array_is_list($value)) {
                return ['arrayValue' => ['values' => array_map([self::class, 'encodeValue'], $value)]];
            }
            return ['mapValue' => ['fields' => self::encodeFields($value)]];
        }

        return ['stringValue' => (string)$value];
    }

    private static function decodeValue(array $value): mixed
    {
        if (array_key_exists('nullValue', $value)) {
            return null;
        }
        if (array_key_exists('booleanValue', $value)) {
            return $value['booleanValue'];
        }
        if (array_key_exists('integerValue', $value)) {
            return (int)$value['integerValue'];
        }
        if (array_key_exists('doubleValue', $value)) {
            return (float)$value['doubleValue'];
        }
        if (array_key_exists('stringValue', $value)) {
            return $value['stringValue'];
        }
        if (array_key_exists('timestampValue', $value)) {
            return $value['timestampValue'];
        }
        if (array_key_exists('arrayValue', $value)) {
            return array_map([self::class, 'decodeValue'], $value['arrayValue']['values'] ?? []);
        }
        if (array_key_exists('mapValue', $value)) {
            return self::decodeFields($value['mapValue']['fields'] ?? []);
        }

        throw new UnexpectedValueException('Firestore returned an unsupported field value.');
    }
}
