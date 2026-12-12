@extends('layouts.app')
@section('title', 'Students')
@section('content')
    <h1>Students</h1>
    <a href="{{ route('students.create') }}" class="btn">Create Student</a>

    <div class="form-group search-group">
        <label for="student-search">Search Students</label>
        <input type="search" id="student-search" placeholder="Search students...">
    </div>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody id="student-table-body">
            {{-- Students will be loaded using Fetch API --}}
        </tbody>
    </table>

    <div id="student-pagination" class="pagination-bar">
        <div class="per-page">
            <label for="student-per-page">Rows per page</label>
            <select id="student-per-page">
                <option value="5">5</option>
                <option value="10" selected>10</option>
                <option value="25">25</option>
                <option value="50">50</option>
            </select>
        </div>

        <div class="page-nav">
            <button type="button" id="student-previous" disabled>Previous</button>
            <span id="student-page-numbers"></span>
            <button type="button" id="student-next">Next</button>
        </div>
    </div>

    <script>
        // Pagination state
        let currentStudentPage = 1;
        let lastStudentPage = 1;
        let studentController = null;
        let studentSearchTimeout;

        const studentSearchInput = document.querySelector('#student-search');
        const studentPerPage = document.querySelector('#student-per-page');
        const studentTableBody = document.querySelector('#student-table-body');
        const studentPageNumbers = document.querySelector('#student-page-numbers');

        function escapeHtml(value) {
            const div = document.createElement('div');
            div.textContent = value ?? '';
            return div.innerHTML;
        }

        async function loadStudents(page = 1) {
            // Abort the previous request and create a new controller
            if (studentController) {
                studentController.abort();
            }
            studentController = new AbortController();

            // Search value, page and rows per page
            const params = new URLSearchParams({
                search: studentSearchInput.value.trim(),
                page: page,
                per_page: studentPerPage.value
            });

            try {
                const response = await fetch(`/students/data?${params.toString()}`, {
                    headers: { 'Accept': 'application/json' },
                    signal: studentController.signal
                });

                if (!response.ok) {
                    throw new Error(`Server responded with status ${response.status}`);
                }

                const data = await response.json();

                studentTableBody.innerHTML = renderStudents(data);

                currentStudentPage = data.current_page;
                lastStudentPage = data.last_page;
                updateStudentPagination(currentStudentPage, lastStudentPage);
            } catch (error) {
                if (error.name === 'AbortError') {
                    return;
                }

                console.error('Loading students failed:', error);
                studentTableBody.innerHTML = messageRow('Something went wrong while loading students. Please try again.');
            }
        }

        function renderStudents(data) {
            if (data.students.length === 0) {
                return messageRow('No students found.');
            }

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            let studentTableRows = '';

            data.students.forEach(student => {
                studentTableRows += `
                    <tr>
                        <td>${student.id}</td>
                        <td>${escapeHtml(student.name)}</td>
                        <td>${escapeHtml(student.email)}</td>
                        <td>${escapeHtml(student.phone)}</td>
                        <td>
                            <a href="/students/${student.id}">View</a>
                            <a href="/students/${student.id}/edit">Edit</a>
                            <form action="/students/${student.id}" method="POST" class="inline-form"
                                  onsubmit="return confirm('Are you sure you want to delete this record?')">
                                <input type="hidden" name="_token" value="${csrfToken}" autocomplete="off">
                                <input type="hidden" name="_method" value="DELETE">
                                <button type="submit" class="btn">Delete</button>
                            </form>
                        </td>
                    </tr>`;
            });

            return studentTableRows;
        }

        // Pages to show, e.g. [1, 2, 3, '...', 8]
        function buildPageList(current, last) {
            const pages = new Set([1, last, current - 1, current, current + 1]);

            if (current <= 3) { pages.add(2); pages.add(3); }
            if (current >= last - 2) { pages.add(last - 1); pages.add(last - 2); }

            const sorted = [...pages].filter(p => p >= 1 && p <= last).sort((a, b) => a - b);

            const list = [];
            sorted.forEach((page, i) => {
                if (i > 0) {
                    const gap = page - sorted[i - 1];
                    if (gap === 2) list.push(page - 1);      // only one page hidden: show it
                    else if (gap > 2) list.push('...');
                }
                list.push(page);
            });

            return list;
        }

        function updateStudentPagination(currentStudentPage, lastStudentPage) {
            const previousButton = document.querySelector('#student-previous');
            const nextButton = document.querySelector('#student-next');

            // Disable Previous on the first page, Next on the last page
            previousButton.disabled = currentStudentPage === 1;
            nextButton.disabled = currentStudentPage === lastStudentPage;

            // Page numbers: highlight the current page
            studentPageNumbers.innerHTML = buildPageList(currentStudentPage, lastStudentPage)
                .map(page => page === '...'
                    ? `<span class="page-dots">...</span>`
                    : `<button type="button" class="page-number ${page === currentStudentPage ? 'active' : ''}"
                               data-page="${page}" ${page === currentStudentPage ? 'aria-current="page"' : ''}>${page}</button>`)
                .join('');
        }

        function messageRow(text) {
            const columns = document.querySelectorAll('table thead th').length;
            return `<tr><td colspan="${columns}">${text}</td></tr>`;
        }

        // Load the first page on initial page load
        document.addEventListener('DOMContentLoaded', function () {
            loadStudents(1);
        });

        // Click on a page number
        studentPageNumbers.addEventListener('click', function (event) {
            const button = event.target.closest('.page-number');
            if (!button) return;

            const page = Number(button.dataset.page);
            if (page !== currentStudentPage) {
                loadStudents(page);
            }
        });

        document.querySelector('#student-next').addEventListener('click', function () {
            if (currentStudentPage < lastStudentPage) {
                loadStudents(currentStudentPage + 1);
            }
        });

        document.querySelector('#student-previous').addEventListener('click', function () {
            if (currentStudentPage > 1) {
                loadStudents(currentStudentPage - 1);
            }
        });

        // Changing rows per page starts again from page 1
        studentPerPage.addEventListener('change', function () {
            loadStudents(1);
        });

        // Debounced search, always starting from page 1
        studentSearchInput.addEventListener('input', function () {
            clearTimeout(studentSearchTimeout);

            studentSearchTimeout = setTimeout(() => {
                loadStudents(1);
            }, 300);
        });
    </script>
@endsection