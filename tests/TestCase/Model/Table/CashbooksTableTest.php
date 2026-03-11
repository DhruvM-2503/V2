<?php
declare(strict_types=1);

namespace App\Test\TestCase\Model\Table;

use App\Model\Table\CashbooksTable;
use Cake\TestSuite\TestCase;

/**
 * App\Model\Table\CashbooksTable Test Case
 */
class CashbooksTableTest extends TestCase
{
    /**
     * Test subject
     *
     * @var \App\Model\Table\CashbooksTable
     */
    protected $Cashbooks;

    /**
     * Fixtures
     *
     * @var array<string>
     */
    protected array $fixtures = [
        'app.Cashbooks',
        'app.Users',
        'app.Transactions',
    ];

    /**
     * setUp method
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        $config = $this->getTableLocator()->exists('Cashbooks') ? [] : ['className' => CashbooksTable::class];
        $this->Cashbooks = $this->getTableLocator()->get('Cashbooks', $config);
    }

    /**
     * tearDown method
     *
     * @return void
     */
    protected function tearDown(): void
    {
        unset($this->Cashbooks);

        parent::tearDown();
    }

    /**
     * Test validationDefault method
     *
     * @return void
     * @link \App\Model\Table\CashbooksTable::validationDefault()
     */
    public function testValidationDefault(): void
    {
        $this->markTestIncomplete('Not implemented yet.');
    }

    /**
     * Test buildRules method
     *
     * @return void
     * @link \App\Model\Table\CashbooksTable::buildRules()
     */
    public function testBuildRules(): void
    {
        $this->markTestIncomplete('Not implemented yet.');
    }
}
