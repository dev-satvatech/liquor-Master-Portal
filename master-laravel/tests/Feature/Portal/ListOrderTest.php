<?php

namespace Tests\Feature\Portal;

use App\Enums\PortalRole;
use App\Models\Category;
use App\Models\Department;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

/**
 * Moving rows and choosing the rows per page in the department and category lists.
 */
class ListOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_department_is_moved_after_or_before_another(): void
    {
        $this->actingAsAdmin();
        [$a, $b, $c, $d] = $this->departments(4)->modelKeys();

        $this->putJson("/portal/departments/{$d}/position", ['after' => $a, 'before' => $b])->assertOk()
            ->assertExactJson(['message' => 'Department 4 was moved.', 'orders' => [$a => 10, $d => 20, $b => 30, $c => 40]]);
        $this->assertSame([$a, $d, $b, $c], $this->listed('departments'));

        // First on a page: only the row that follows is known.
        $this->putJson("/portal/departments/{$c}/position", ['after' => null, 'before' => $d])->assertOk();
        $this->assertSame([$a, $c, $d, $b], $this->listed('departments'));

        $this->putJson("/portal/departments/{$a}/position", ['after' => $b, 'before' => null])->assertOk();
        $this->assertSame([$c, $d, $b, $a], $this->listed('departments'));
    }

    public function test_a_category_moves_with_its_subcategories_and_only_changes_its_siblings(): void
    {
        $this->actingAsAdmin();
        [$department, $otherDepartment] = $this->departments(2)->all();
        [$a, $b] = $this->categories($department, 2);
        $child = Category::factory()->childOf($a)->create(['category_sort_order' => 7]);
        $other = Category::factory()->for($otherDepartment)->create(['category_sort_order' => 7]);

        $this->putJson("/portal/categories/{$a->category_id}/position", ['after' => $b->category_id])->assertOk()
            ->assertJsonPath('orders', [$b->category_id => 10, $a->category_id => 20]);
        $this->assertSame([$b->category_id, $a->category_id, $child->category_id, $other->category_id], $this->listed('categories'));
        $this->assertSame([7, 7], [$child->refresh()->category_sort_order, $other->refresh()->category_sort_order]);

        // Rows with another parent or department, and the row itself, are not a place in this list.
        foreach ([$child, $other, $a] as $target) {
            $this->putJson("/portal/categories/{$a->category_id}/position", ['after' => $target->category_id])->assertUnprocessable();
        }
    }

    #[TestWith(['departments'])]
    #[TestWith(['categories'])]
    public function test_moving_needs_the_right_permission_and_a_place(string $list): void
    {
        $records = $list === 'departments' ? $this->departments(2) : $this->categories(Department::factory()->create(), 2);
        [$first, $second] = $records->modelKeys();
        $url = "/portal/{$list}/{$second}/position";

        $this->putJson($url, ['before' => $first])->assertUnauthorized();

        $this->actingAs(User::factory()->portal()->create());
        $this->get("/portal/{$list}")->assertOk()->assertDontSee('data-drag-handle', false);
        $this->putJson($url, ['before' => $first])->assertForbidden();

        $this->actingAsAdmin();
        $this->get("/portal/{$list}")->assertSee('data-drag-handle', false)->assertSee(route("portal.{$list}.move", $second));
        $this->putJson($url, [])->assertUnprocessable();
        $this->putJson($url, ['after' => 'x'])->assertUnprocessable();
        $this->putJson($url, ['after' => 999999])->assertUnprocessable();
        $this->assertSame([$first, $second], $this->listed($list));
    }

    #[TestWith(['departments'])]
    #[TestWith(['categories'])]
    public function test_rows_per_page_can_be_chosen_and_are_remembered(string $list): void
    {
        $this->actingAsAdmin();
        $list === 'departments' ? $this->departments(30) : $this->categories(Department::factory()->create(), 30);

        $this->assertCount(25, $this->listed($list));
        $this->assertCount(10, $this->listed($list, '?per_page=10'));
        $this->assertCount(10, $this->listed($list), 'The choice is remembered.');
        $this->assertCount(7, $this->listed($list, '?per_page=custom&per_page_custom=7'));
        $this->assertCount(2, $this->listed($list, '?page=5'));

        $this->get("/portal/{$list}?per_page=7&status=active&q=e")
            ->assertSee('<option value="custom" selected', false)
            ->assertSee('<input type="hidden" name="status" value="active">', false)
            ->assertSee('per_page=7&amp;status=active&amp;q=e&amp;page=2', false);

        // Not a number keeps the last choice. A number out of range becomes the nearest allowed one.
        foreach (['abc', '', '2.5', 'custom'] as $invalid) {
            $this->assertCount(7, $this->listed($list, "?per_page={$invalid}"));
        }
        $this->assertCount(7, $this->listed($list, '?per_page[]=9'));
        $this->assertCount(1, $this->listed($list, '?per_page=-5'));
        $this->assertSame(500, $this->get("/portal/{$list}?per_page=99999")->viewData($list)->perPage());
    }

    private function actingAsAdmin(): void
    {
        $this->actingAs(User::factory()->portal(PortalRole::Admin)->create());
    }

    /**
     * @return Collection<int, Department>
     */
    private function departments(int $count): Collection
    {
        return Department::factory()->count($count)->sequence(fn ($sequence): array => [
            'department_name' => 'Department '.($sequence->index + 1), 'department_sort_order' => $sequence->index,
        ])->create();
    }

    /**
     * @return Collection<int, Category>
     */
    private function categories(Department $department, int $count): Collection
    {
        return Category::factory()->for($department)->count($count)->sequence(fn ($sequence): array => ['category_sort_order' => $sequence->index])->create();
    }

    /**
     * @return list<int>
     */
    private function listed(string $list, string $query = ''): array
    {
        return $this->get("/portal/{$list}{$query}")->assertOk()->viewData($list)->getCollection()->map->getKey()->all();
    }
}
