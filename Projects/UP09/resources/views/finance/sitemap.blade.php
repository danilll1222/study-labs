<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
@foreach($ids as $id)
  <url><loc>{{ url('/finance?id='.$id) }}</loc></url>
@endforeach
</urlset>
