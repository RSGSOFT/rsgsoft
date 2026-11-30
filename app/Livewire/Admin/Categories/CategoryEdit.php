<?php

namespace App\Livewire\Admin\Categories;

use App\Actions\Admin\Catalog\SaveCategory;
use App\Livewire\Admin\Concerns\AuthorizesAdmin;
use App\Livewire\Admin\Concerns\SuggestsSlugs;
use App\Livewire\Admin\Forms\CategoryForm;
use App\Models\Category;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class CategoryEdit extends Component
{
    use AuthorizesAdmin, SuggestsSlugs;

    #[Locked]
    public ?int $categoryId = null;

    public CategoryForm $form;

    public function mount(?Category $category = null): void
    {
        $category = $category?->exists ? $category : null;
        $this->categoryId = $category?->getKey();
        $this->form->fillFrom($category);
    }

    public function save(SaveCategory $saveCategory): void
    {
        $this->form->validateFor($this->categoryId);

        $saveCategory->handle($this->category(), $this->form->payload());

        session()->flash('admin.status', __('admin.common.saved'));

        $this->redirectRoute('admin.categories.index');
    }

    public function render(): View
    {
        $category = $this->category();

        return view('livewire.admin.categories.edit', [
            'category' => $category,
            'parentOptions' => $this->parentOptions(),
            'hasChildren' => $category !== null && $category->children()->exists(),
        ])->title($category === null
            ? __('admin.categories.create_title')
            : __('admin.categories.edit_title', ['name' => $category->name]));
    }

    protected function category(): ?Category
    {
        return $this->categoryId === null ? null : Category::query()->findOrFail($this->categoryId);
    }

    /**
     * Possible parents: top-level categories other than this one.
     *
     * @return Collection<int, Category>
     */
    protected function parentOptions(): Collection
    {
        return Category::query()
            ->topLevel()
            ->when($this->categoryId !== null, fn ($query) => $query->whereKeyNot($this->categoryId))
            ->ordered()
            ->get();
    }
}
