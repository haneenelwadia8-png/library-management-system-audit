  <div id="books" class="currently-market">
    <div class="container">
      <div class="row">
        <div class="col-lg-6">
          <div class="section-heading">
            <div class="line-dec"></div>
            <h2><em>Items</em> Currently In The Market.</h2>
          </div>
        </div>

        <div class="col-lg-6">
          <div class="filters">
            <ul>
              <li data-filter="*"  class="active">All Books</li>
              <li data-filter=".msc">Popular</li>
              <li data-filter=".dig">Latest</li>
              
            </ul>
          </div>
        </div>

        <div class="col-lg-12">
          <div class="row grid">

          @foreach($data as $book)

            <div class="col-lg-6 currently-market-item all msc">
              <div class="item">
                <div class="left-image">
                  <img src="{{ asset('book/' . $book->book_img) }}" alt="" style="border-radius: 20px; min-width: 195px;">
                </div>
                <div class="right-content">
                  <h4>{{$book->title}}</h4>
                  <span class="author">
                    <img src="{{ asset('auther/' . $book->auther_img) }}" alt="" style="max-width: 50px; border-radius: 50%;">
                    <h6>{{$book->auther_name}}</h6>
                  </span>
                  <div class="line-dec"></div>
                  <span class="bid">
                    Current Available<br><strong>{{$book->quantity}}</strong><br>
                  </span>

                  <div class="text-button">
                    <a href="{{url('book_details', $book->id)}}">View Book Details</a>
                  </div>
                  </br>
                  <div class="">
                    @auth
                      <form action="{{ url('borrow_books', $book->id) }}" method="POST" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-primary">Apply to Borrow</button>
                      </form>
                    @else
                      <a class="btn btn-secondary disabled" href="#" title="Please login first">Login to Borrow</a>
                    @endauth
                  </div>
                </div>
              </div>
            </div>

            @endforeach
          </div>
          <div class="d-flex justify-content-center mt-4">
            {{ $data->links('pagination::bootstrap-5') }}
          </div>
        </div>
      </div>
    </div>
  </div>
