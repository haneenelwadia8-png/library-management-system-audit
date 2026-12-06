<!DOCTYPE html>
<html>
  <head>
    @include('admin.css')

    <script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/2.1.2/sweetalert.min.js"
      integrity="sha512-AA1Bzp5Q0K1KanKKmvN/4d3IRKVlv9PYgwFPvm32nPO6QS8yH1HO7LbgB1pgiOxPtfeg5zEn2ba64MUcqJx6CA=="
      crossorigin="anonymous" referrerpolicy="no-referrer"></script>

    <style>
      .card {
        background: #2f333e;
        border: none;
        border-radius: 8px;
        color: #fff;
      }

      .card-header {
        border-bottom: 1px solid rgba(255,255,255,0.1);
      }

      .table {
        color: #fff;
        margin-top: 20px;
      }

      .table th {
        background-color: #3b4252;
        color: #fff;
        font-weight: 600;
        text-align: center;
        vertical-align: middle;
      }

      .table td {
        vertical-align: middle;
        text-align: center;
        color: #ddd;
      }

      .table img {
        border-radius: 8px;
        object-fit: cover;
      }

      .img_auther {
        width: 70px;
        height: 70px;
        border-radius: 50%;
      }

      .img_book {
        width: 80px;
        height: auto;
      }

      .btn {
        padding: 5px 10px;
        font-size: 14px;
      }

      .alert {
        margin-bottom: 20px;
      }
    </style>
  </head>

  <body>
    @include('admin.header')

    <div class="d-flex align-items-stretch">
      @include('admin.sidebar')

      <div class="page-content">
        <div class="container-fluid py-4">

          {{-- Flash Message --}}
          @if(session()->has('message'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
              {{ session()->get('message') }}
              <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
              </button>
            </div>
          @endif

          {{-- Book Table --}}
          <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
              <h4 class="mb-0">All Books</h4>
              <div>
                <a href="{{ url('add_book') }}" class="btn btn-primary btn-sm">+ Add New Book</a>
                <a href="{{ route('generateAllQrPdf') }}" class="btn btn-danger btn-sm ml-2">📄 Download All QR</a>
              </div>
            </div>

            <div class="card-body table-responsive">
              <table class="table table-bordered table-hover align-middle">
                <thead>
                  <tr>
                    <th>Book Title</th>
                    <th>Author Name</th>
                    <th>Price</th>
                    <th>Quantity</th>
                    <th>Description</th>
                    <th>Category</th>
                    <th>Author Image</th>
                    <th>Book Image</th>
                    <th>QR Code</th>
                    <th>Actions</th>
                  </tr>
                </thead>

                <tbody>
                  @foreach($book as $b)
                    <tr>
                      <td>{{ $b->title }}</td>
                      <td>{{ $b->auther_name }}</td>
                      <td>Rp{{ number_format($b->price, 0, ',', '.') }}</td>
                      <td>{{ $b->quantity }}</td>
                      <td style="max-width: 250px; white-space: normal;">{{ Str::limit($b->description, 100) }}</td>
                      <td>{{ $b->category->cat_title ?? '-' }}</td>

                      <td>
                        <img class="img_auther" src="{{ asset('auther/' . $b->auther_img) }}" alt="Author">
                      </td>

                      <td>
                        <img class="img_book" src="{{ asset('book/' . $b->book_img) }}" alt="Book">
                      </td>

                      <td>
                        <img src="data:image/png;base64,{{ $b->qr_base64 }}" 
                             alt="QR Code" 
                             style="width:80px; border:2px solid #444; background:#fff; border-radius:6px; padding:4px;">
                        <p class="mt-2 text-light"><strong>{{ $b->book_code }}</strong></p>
                        <a href="{{ url('download-qr/' . $b->id) }}" class="btn btn-secondary btn-sm mt-2">Download QR</a>
                      </td>

                      <td>
                        <a href="{{ url('edit_book', $b->id) }}" class="btn btn-info btn-sm">Edit</a>
                        <form action="{{ url('book_delete', $b->id) }}" method="POST" class="d-inline">
                          @csrf
                          @method('DELETE')
                          <button type="submit" onclick="confirmation(event)" class="btn btn-danger btn-sm">Delete</button>
                        </form>
                      </td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
            <div class="d-flex justify-content-center mt-3">
              {{ $book->links('pagination::bootstrap-4') }}
            </div>
          </div>

        </div>
      </div>

      @include('admin.footer')
    </div>

    <script>
      function confirmation(ev) {
        ev.preventDefault();
        var formToSubmit = ev.currentTarget.closest('form');

        swal({
          title: "Are you sure?",
          text: "Once deleted, this book record cannot be recovered!",
          icon: "warning",
          buttons: true,
          dangerMode: true,
        })
        .then((willDelete) => {
          if (willDelete) {
            formToSubmit.submit();
          }
        });
      }
    </script>
  </body>
</html>
