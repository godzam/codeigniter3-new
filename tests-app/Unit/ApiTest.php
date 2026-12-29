<?php

namespace AppTests\Unit;

use App\Api\Access;
use App\Api\ListQuery;
use App\Api\OpenApi;
use App\Api\Payload;
use App\Crud\Definition;
use PHPUnit\Framework\TestCase;

final class ApiTest extends TestCase
{
    /**
     * @param array<string, mixed> $changes
     *
     * @return array<string, mixed>
     */
    private function module(array $changes = []): array
    {
        $options = ['mode' => 'static', 'items' => [['value' => 's', 'label' => 'Shoes'], ['value' => '2', 'label' => 'Hats']]];
        $result = Definition::normalize($changes + [
            'title' => 'Products', 'slug' => 'products', 'api' => ['read', 'create', 'edit', 'delete'],
            'fields' => [
                ['name' => 'name', 'label' => 'Name', 'type' => 'text', 'required' => true, 'list' => true],
                ['name' => 'price', 'label' => 'Price', 'type' => 'number'],
                ['name' => 'stock', 'label' => 'Stock', 'type' => 'number', 'integer' => true],
                ['name' => 'released', 'label' => 'Released', 'type' => 'date'],
                ['name' => 'tags', 'label' => 'Tags', 'type' => 'multiselect', 'options' => $options],
                ['name' => 'kind', 'label' => 'Kind', 'type' => 'select', 'options' => $options],
                ['name' => 'pin', 'label' => 'Pin', 'type' => 'password'],
                ['name' => 'photo', 'label' => 'Photo', 'type' => 'image'],
            ],
        ], null, [], static fn () => false);
        $this->assertSame([], $result['errors']);

        return $result['definition'];
    }

    public function testAModuleHasNoApiUnlessAskedFor(): void
    {
        $this->assertSame([], Definition::apiActions($this->module(['api' => null])));
        $this->assertSame([], Definition::apiActions(['slug' => 'made_before_the_setting']));
    }

    public function testTheApiCannotOfferWhatTheModuleCannotDo(): void
    {
        $this->assertSame(['read', 'edit'], $this->module(['actions' => ['edit'], 'api' => ['delete', 'edit', 'read', 'drop']])['api']);
    }

    public function testEditingWithoutTheSettingKeepsTheApi(): void
    {
        $old = $this->module(['api' => ['read']]);
        $new = Definition::normalize(['title' => 'New title', 'fields' => $old['fields']], $old, [], static fn () => false);

        $this->assertSame(['read'], $new['definition']['api']);
    }

    public function testKeysAreStoredAsHashesAndReadFromHeadersOnly(): void
    {
        $key = Access::generate();

        $this->assertTrue(Access::wellFormed($key['plain']));
        $this->assertSame(Access::hash($key['plain']), $key['hash']);
        $this->assertStringNotContainsString($key['hint'], $key['hash']);
        $this->assertSame('abc', Access::fromRequest(['HTTP_AUTHORIZATION' => 'bearer abc']));
        $this->assertSame('abc', Access::fromRequest(['REDIRECT_HTTP_AUTHORIZATION' => 'Bearer abc']));
        $this->assertSame('abc', Access::fromRequest(['HTTP_AUTHORIZATION' => 'Basic eDp5', 'HTTP_X_API_KEY' => ' abc ']));
        $this->assertSame('', Access::fromRequest(['QUERY_STRING' => 'api_key=abc']));
    }

    public function testAKeyMayOnlyDoWhatItAndTheModuleBothAllow(): void
    {
        $module = $this->module(['api' => ['read', 'create']]);

        $this->assertSame(['products' => ['read']], Access::abilities(['products' => ['read', 'delete'], 'other' => ['read']], [$module]));
        $this->assertSame([], Access::abilities('products', [$module]));
        $this->assertTrue(Access::allows(['products' => ['read']], $module, 'read'));
        $this->assertFalse(Access::allows(['products' => ['read']], $module, 'create'));
        $this->assertFalse(Access::allows(['products' => ['delete']], $module, 'delete'), 'switched off in the generator later');
    }

    public function testListQuery(): void
    {
        $q = ListQuery::parse(['page' => '2', 'per_page' => '5', 'q' => ' red  shirt ', 'sort' => '-price, name', 'filter' => ['kind' => 's', 'released' => '']], $this->module());

        $this->assertSame([], $q['errors']);
        $this->assertSame([2, 5], [$q['page'], $q['per_page']]);
        $this->assertSame(['red', 'shirt'], $q['terms']);
        $this->assertSame([['price', 'DESC'], ['name', 'ASC']], $q['sort']);
        $this->assertSame(['kind' => 's', 'released' => null], $q['filter']);
    }

    public function testListQueryRefusesWhatItDoesNotKnow(): void
    {
        $q = ListQuery::parse([
            'page' => '0', 'per_page' => '101', 'kind' => 's', 'sort' => 'pin', 'q' => ['x'],
            'filter' => ['pin' => 'x', 'price' => 'abc', 'released' => '2027-02-30', 'name' => ['x'], '1=1 OR name' => 'x'],
        ], $this->module());

        $this->assertEqualsCanonicalizing(
            ['page', 'per_page', 'kind', 'sort', 'q', 'filter.pin', 'filter.price', 'filter.released', 'filter.name', 'filter.1=1 OR name'],
            array_keys($q['errors'])
        );
        $this->assertSame([], $q['filter']);
        $this->assertArrayHasKey('page', ListQuery::parse(['page' => '3', 'per_page' => '50'], $this->module(), 100)['errors']);
    }

    public function testRecordsAreTypedAndNeverShowPasswords(): void
    {
        $record = Payload::record($this->module(), [
            'id' => '7', 'name' => 'Cap', 'price' => '9.50', 'stock' => '3', 'tags' => '["s","2"]', 'kind' => '2',
            'pin' => 'hash', 'photo' => 'crud/products/a.png', 'created_at' => '2027-01-31 10:00:00',
        ], ['tags' => ['s' => 'Shoes', '2' => 'Hats'], 'kind' => ['2' => 'Hats']], 'https://x.test/uploads/');

        $this->assertSame([7, 9.5, 3, ['s', '2'], '2', null], [$record['id'], $record['price'], $record['stock'], $record['tags'], $record['kind'], $record['released']]);
        $this->assertSame('https://x.test/uploads/crud/products/a.png', $record['photo']);
        $this->assertSame(['tags' => ['Shoes', 'Hats'], 'kind' => 'Hats'], $record['_labels']);
        $this->assertStringStartsWith('2027-01-31T10:00:00', $record['created_at']);
        $this->assertArrayNotHasKey('pin', $record);
    }

    public function testARecordCanBeSentBackAsItWasRead(): void
    {
        $module = $this->module();
        $record = Payload::record($module, ['id' => 7, 'name' => 'Cap', 'price' => '9.50', 'photo' => 'crud/products/a.png'], [], '/uploads/');
        $read = Payload::read($module, $record, [], $record);

        $this->assertSame([], $read['errors']);
        $this->assertSame('9.5', $read['input']['price']);
        $this->assertNotContains('photo', $read['fields']);
        $this->assertNotContains('pin', $read['fields']);
        $this->assertSame([], $read['remove']);
    }

    public function testPayloadRefusesUnknownFieldsAndWrongShapes(): void
    {
        $read = Payload::read($this->module(), [
            'nmae' => 'x', 'name' => ['x'], 'stock' => true, 'tags' => [['x']], 'photo' => 'https://evil.test/x.png',
        ], ['name' => ['error' => 0], 'nope' => ['error' => 0]]);

        $this->assertEqualsCanonicalizing(['nmae', 'name', 'stock', 'tags', 'photo', 'nope'], array_keys($read['errors']));
    }

    public function testPayloadUploads(): void
    {
        $module = $this->module();

        $this->assertSame(['photo'], Payload::read($module, ['photo' => null], [])['remove']);
        $this->assertSame(['photo'], Payload::read($module, [], ['photo' => ['error' => 0]])['fields']);
        $this->assertArrayHasKey('photo', Payload::read($module, [], ['photo' => ['error' => [0, 0]]])['errors']);
    }

    public function testDocumentationDescribesOnlyWhatIsOffered(): void
    {
        $doc = json_decode((string) json_encode(OpenApi::document([$this->module(['api' => ['read', 'create']])], 'Shop', 'https://x.test/api/v1')), true);

        $this->assertSame(['get', 'post'], array_keys($doc['paths']['/products']));
        $this->assertSame(['get', 'parameters'], array_keys($doc['paths']['/products/{id}']));
        $this->assertSame(['name'], $doc['components']['schemas']['products_input']['required']);
        $this->assertArrayNotHasKey('pin', $doc['components']['schemas']['products']['properties']);
        $this->assertTrue($doc['components']['schemas']['products_input']['properties']['pin']['writeOnly']);
        $this->assertSame(['s', '2'], $doc['components']['schemas']['products_input']['properties']['kind']['enum']);
    }
}
