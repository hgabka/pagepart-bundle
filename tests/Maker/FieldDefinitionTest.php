<?php

namespace Hgabka\PagePartBundle\Tests\Maker;

use Hgabka\PagePartBundle\Maker\FieldDefinition;
use Hgabka\PagePartBundle\Maker\FieldType;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * @coversNothing
 */
class FieldDefinitionTest extends TestCase
{
    public function testParse(): void
    {
        $field = FieldDefinition::parse('heading:string:required:translate');

        $this->assertSame('heading', $field->name);
        $this->assertSame(FieldType::String, $field->type);
        $this->assertFalse($field->nullable);
        $this->assertTrue($field->translate);
    }

    public function testTheTypeDefaultsToStringAndTheFieldToNullable(): void
    {
        $field = FieldDefinition::parse('subtitle');

        $this->assertSame(FieldType::String, $field->type);
        $this->assertTrue($field->nullable);
        $this->assertFalse($field->translate);
    }

    public function testNamesAndGetters(): void
    {
        $field = FieldDefinition::parse('buttonLabel:string');
        $this->assertSame('button_label', $field->snake());
        $this->assertSame('ButtonLabel', $field->studly());
        $this->assertSame('getButtonLabel', $field->getter());
        $this->assertSame('setButtonLabel', $field->setter());
        $this->assertSame('isFeatured', FieldDefinition::parse('featured:boolean')->getter(), 'a boolean has an is-getter');
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function invalid(): iterable
    {
        yield 'unknown type' => ['heading:varchar', 'Unknown field type "varchar"'];
        yield 'unknown flag' => ['heading:string:optional', 'Unknown flag "optional"'];
        yield 'a number could not be translated' => ['count:integer:translate', 'only string, text and wysiwyg'];
        yield 'not camelCase' => ['Heading:string', 'is not a field name'];
        yield 'with a dash' => ['button-label:string', 'is not a field name'];
        yield 'starts with a digit' => ['1st:string', 'is not a field name'];
        yield 'the id' => ['id:integer', 'cannot be a field name'];
        yield 'a sql word' => ['order:integer', 'cannot be a field name'];
        yield 'a php word' => ['class:string', 'cannot be a field name'];
    }

    #[DataProvider('invalid')]
    public function testInvalidDefinitions(string $definition, string $message): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        FieldDefinition::parse($definition);
    }
}
