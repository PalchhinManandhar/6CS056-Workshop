@extends('layouts.app')
@section('title', 'Courses')
@section('content')
    <h1>Courses</h1>
    <a href="{{ route('courses.create') }}" class="btn">Create Course</a>
    <div class="form-group search-group">
        <label for="course-search">Search Courses</label>
        <input type="search" id="course-search" placeholder="Search by course name...">
    </div>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                @if(auth()->user()->role === 'admin')
                    <th>Owner</th>
                @endif
                <th>Duration</th>
                <th>Fee</th>
                <th>Difficulty</th>
                <th>Active</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody id="course-results">
            @forelse($courses as $course)
                <tr>
                    <td>{{ $course->id }}</td>
                    <td>{{ $course->name }}</td>
                    @if(auth()->user()->role === 'admin')
                        <td>{{ $course->user->name }}</td>
                    @endif
                    <td>{{ $course->duration }} weeks</td>
                    <td>{{ number_format($course->fee, 2) }}</td>
                    <td>{{ $course->difficulty }}</td>
                    <td>{{ $course->is_active ? 'Yes' : 'No' }}</td>
                    <td>
                        <a href="{{ route('courses.show', $course) }}">View</a>
                        <a href="{{ route('courses.edit', $course) }}">Edit</a>
                        <x-delete-form :action="route('courses.destroy', $course)" />
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8">No courses found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <script>
        let courseController = null;
        const isAdmin = {{ auth()->user()->role === 'admin' ? 'true' : 'false' }};
        const searchInput = document.querySelector('#course-search');
        const courseResults = document.querySelector('#course-results');
        let searchTimeout;

        async function searchCourses(search) {
            if (courseController) {
                courseController.abort();
            }

            courseController = new AbortController();
            
            // Build URLSearchParams with the search term
            const params = new URLSearchParams({ search: search });

            try{
                // Send a fetch request to the /courses/search route
                const response = await fetch(`/courses/search?${params.toString()}`, {
                    headers: { 'Accept': 'application/json' },
                    signal: courseController.signal
                });

                if (!response.ok) {
                    throw new Error (`Server responded with status ${response.status}`);
                }

                const courses = await response.json();

                // Update the table with the returned data
                if (courses.length === 0) {
                    courseResults.innerHTML = messageRow('No courses found.');
                    return;
                }

                // Use buildTableRow to build a <tr> element for each course returned on search
                courseResults.innerHTML = courses.map(buildTableRow).join('');
            } catch (error) {
                if (error.name === 'AbortError') {
                    return;
                }

                console.error('Course search failed:', error);
                courseResults.innerHTML = messageRow('Something went wrong while searching. Please try again.');
            }
        }
        
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);

            const value = this.value;
            searchTimeout = setTimeout(() => {
                searchCourses(this.value);
            }, 400);
        });

        function buildTableRow(course) {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

            return `
                <tr>
                    <td>${course.id}</td>
                    <td>${course.name}</td>
                    ${isAdmin ? `<td>${course.user?.name ?? ''}</td>` : ''}
                    <td>${course.duration}</td>
                    <td>Rs. ${Number(course.fee).toFixed(2)}</td>
                    <td>${course.difficulty}</td>
                    <td>${course.is_active ? 'Yes' : 'No'}</td>
                    <td>
                        <a href="/courses/${course.id}">View</a>
                        <a href="/courses/${course.id}/edit">Edit</a>

                        <form action="/courses/${course.id}" method="POST" class="inline-form" onsubmit="return confirm('Are you sure you want to delete this record?')">

                        <input type="hidden" name="_token" value="${csrfToken}" autocomplete="off">

                        <input type="hidden" name="_method" value="DELETE">
                        <button type="submit" class="btn">Delete</button>
                        </form>
                    </td>
                </tr>
            `
        }

        function messageRow(text) {
            const columns = document.querySelectorAll('table thead th').length;
            return `<tr><td colspan="${columns}">${text}</td></tr>`;
        }
    </script>
@endsection