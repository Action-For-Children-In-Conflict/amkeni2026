<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'can:manage-content'])->prefix('admin')->group(function () {
    Route::livewire('categories', 'category.index')->name('admin.categories.index');
    Route::livewire('categories/create', 'category.create')->name('admin.categories.create');
    Route::livewire('categories/{category}', 'category.edit')->name('admin.categories.edit');

    Route::livewire('blog', 'blog.index')->name('admin.blogs.index');
    Route::livewire('blog/create', 'blog.create')->name('admin.blogs.create');
    Route::livewire('blog/{blog}', 'blog.edit')->name('admin.blogs.edit');

    Route::livewire('partners', 'partners.index')->name('admin.partners.index');
    Route::livewire('partners/create', 'partners.create')->name('admin.partners.create');
    Route::livewire('partners/{partner}', 'partners.edit')->name('admin.partners.edit');

    Route::livewire('programs', 'programs.index')->name('admin.programs.index');
    Route::livewire('programs/create', 'programs.create')->name('admin.programs.create');
    Route::livewire('programs/{program}', 'programs.edit')->name('admin.programs.edit');

    Route::livewire('tags', 'tags.index')->name('admin.tags.index');
    Route::livewire('tags/create', 'tags.create')->name('admin.tags.create');
    Route::livewire('tags/{tag}', 'tags.edit')->name('admin.tags.edit');

    Route::livewire('events', 'events.index')->name('admin.events.index');
    Route::livewire('events/create', 'events.create')->name('admin.events.create');
    Route::livewire('events/{event}', 'events.edit')->name('admin.events.edit');

    Route::livewire('publications', 'publications.index')->name('admin.publications.index');
    Route::livewire('publications/create', 'publications.create')->name('admin.publications.create');
    Route::livewire('publications/{publication}', 'publications.edit')->name('admin.publications.edit');

    Route::livewire('staff', 'staff.index')->name('admin.staff.index');
    Route::livewire('staff/create', 'staff.create')->name('admin.staff.create');
    Route::livewire('staff/{staff}', 'staff.edit')->name('admin.staff.edit');

    Route::livewire('testmonials', 'testmonials.index')->name('admin.testmonials.index');
    Route::livewire('testmonials/create', 'testmonials.create')->name('admin.testmonials.create');
    Route::livewire('testmonials/{testmonial}', 'testmonials.edit')->name('admin.testmonials.edit');

    Route::livewire('jobs', 'jobs.index')->name('admin.jobs.index');
    Route::livewire('jobs/create', 'jobs.create')->name('admin.jobs.create');
    Route::livewire('jobs/{job}', 'jobs.edit')->name('admin.jobs.edit');

    Route::livewire('enquiries', 'contacts.index')->name('admin.contacts.index');
});

Route::middleware(['auth', 'verified', 'can:manage-users'])->prefix('admin')->group(function () {
    Route::livewire('users', 'users.index')->name('admin.users.index');
});
