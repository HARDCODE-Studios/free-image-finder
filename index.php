<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" />
  <link rel="icon" href="images/fif-logo.png" type="image/x-icon">
  <meta http-equiv="Content-Language" content="en">

  <meta name="description" content="Free Image Finder by HARDCODE STUDIOS | Search for Free-To-Use Images for Commercial-Use provided by Unsplash, Pexels, and Pixabay.">
  <meta name="keywords" content="free images, commercial use, Unsplash, Pexels, Pixabay, image search, HARDCODE STUDIOS">
  <link rel="canonical" href="https://hardcode-studios.com/free-image-finder">
  <meta property="og:title" content="Free Image Finder by HARDCODE STUDIOS">
  <meta property="og:description" content="Search for Free-To-Use Images for Commercial-Use provided by Unsplash, Pexels, and Pixabay.">
  <meta property="og:url" content="https://hardcode-studios.com/free-image-finder">
  <meta property="og:image" content="https://hardcode-studios.com/images/logo/HC-logo-square.jpg">
  <meta name="twitter:card" content="summary">
  <meta name="twitter:title" content="Free Image Finder by HARDCODE STUDIOS">
  <meta name="twitter:description" content="Search for Free-To-Use Images for Commercial-Use provided by Unsplash, Pexels, and Pixabay.">
  <meta name="twitter:image" content="https://hardcode-studios.com/images/logo/HC-logo-square.jpg">
  
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js" integrity="sha512-v2CJ7UaYy4JwqLDIrZUI/4hqeoQieOmAZNXBeQyjo21dadnwR+8ZaIJVT8EE2iyI61OV8e6M8PP2/4hpQINQ/g==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/tailwindcss/2.2.19/tailwind.min.css" referrerpolicy="no-referrer" />
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jqueryui/1.13.2/jquery-ui.min.js" integrity="sha512-57oZ/vW8ANMjR/KQ6Be9v/+/h6bq9/l3f0Oc7vn6qMqyhvPd1cvKBRWWpzu0QoneImqr2SkmO4MSqU+RpHom3Q==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
  <link rel="stylesheet" href="scripts/css/main.css?v=<?php echo uniqid(); ?>">
  <script src="scripts/js/main.js?v=<?php echo uniqid(); ?>"></script>
</head>

<body>
<div class="container-fluid">
    <h1 class="fif-brand" title="Free Image Finder"><img src="images/fif-logo.png" alt="[FIF] Free Image Finder"></h1>
    <h1 title="Check each partners license for more information.">> Free For Commercial-Use Images in <?php echo date("Y"); ?></h1>
    <div class="row" style="margin: 10px auto 5px;">
      <form id="one-query-to-rule-them-all" style="display:inline-flex;">
        <input type="text" id="search-input" placeholder="Search Something..." required>
        <button type="submit" id="begin-search">Search</button>
      </form>
    </div>
    
    <!-- Filter Controls -->
    <div class="filter-controls" style="margin: 10px auto; display: none;" id="filter-section">
      <div class="filter-row">
        <label for="orientation-filter">Orientation:</label>
        <select id="orientation-filter">
          <option value="">Any Orientation</option>
          <option value="landscape">Landscape</option>
          <option value="portrait">Portrait</option>
          <option value="squarish">Square</option>
        </select>
        
        <label for="color-filter">Color:</label>
        <select id="color-filter">
          <option value="">Any Color</option>
          <option value="black_and_white">Black & White</option>
          <option value="black">Black</option>
          <option value="white">White</option>
          <option value="red">Red</option>
          <option value="orange">Orange</option>
          <option value="yellow">Yellow</option>
          <option value="green">Green</option>
          <option value="blue">Blue</option>
          <option value="purple">Purple</option>
          <option value="pink">Pink</option>
        </select>
        
        <label for="size-filter">Size (Pexels):</label>
        <select id="size-filter">
          <option value="">Any Size</option>
          <option value="large">Large (24MP)</option>
          <option value="medium">Medium (12MP)</option>
          <option value="small">Small (4MP)</option>
        </select>
        
        <label for="category-filter">Category (Pixabay):</label>
        <select id="category-filter">
          <option value="">Any Category</option>
          <option value="backgrounds">Backgrounds</option>
          <option value="fashion">Fashion</option>
          <option value="nature">Nature</option>
          <option value="science">Science</option>
          <option value="education">Education</option>
          <option value="feelings">Feelings</option>
          <option value="health">Health</option>
          <option value="people">People</option>
          <option value="religion">Religion</option>
          <option value="places">Places</option>
          <option value="animals">Animals</option>
          <option value="industry">Industry</option>
          <option value="computer">Computer</option>
          <option value="food">Food</option>
          <option value="sports">Sports</option>
          <option value="transportation">Transportation</option>
          <option value="travel">Travel</option>
          <option value="buildings">Buildings</option>
          <option value="business">Business</option>
          <option value="music">Music</option>
        </select>
        
        <label for="order-filter">Sort (Unsplash):</label>
        <select id="order-filter">
          <option value="">Default</option>
          <option value="latest">Latest</option>
          <option value="oldest">Oldest</option>
          <option value="popular">Popular</option>
          <option value="views">Most Viewed</option>
          <option value="downloads">Most Downloaded</option>
        </select>

        <label for="media-type-filter">Results:</label>
        <select id="media-type-filter">
          <option value="photos">Photos</option>
          <option value="videos">Videos (Pexels + Pixabay)</option>
          <option value="all">Photos + Videos</option>
        </select>
        
        <label for="source-filter">Sources:</label>
        <div class="custom-multiselect" id="source-filter-container">
          <div class="multiselect-trigger">
            <span class="multiselect-text">All Sources</span>
            <span class="multiselect-arrow">▼</span>
          </div>
          <div class="multiselect-options">
            <label class="multiselect-option">
              <input type="checkbox" value="unsplash" checked>
              <span class="checkmark"></span>
              <span class="option-text">Unsplash</span>
            </label>
            <label class="multiselect-option">
              <input type="checkbox" value="pexels" checked>
              <span class="checkmark"></span>
              <span class="option-text">Pexels</span>
            </label>
            <label class="multiselect-option">
              <input type="checkbox" value="pixabay" checked>
              <span class="checkmark"></span>
              <span class="option-text">Pixabay</span>
            </label>
            <label class="multiselect-option">
              <input type="checkbox" value="openverse" checked>
              <span class="checkmark"></span>
              <span class="option-text">Openverse (CC0 / public domain)</span>
            </label>
            <label class="multiselect-option">
              <input type="checkbox" value="wikimedia" checked>
              <span class="checkmark"></span>
              <span class="option-text">Wikimedia Commons (CC0 / public domain)</span>
            </label>
          </div>
        </div>
        
        <button type="button" id="clear-filters">Clear Filters</button>
      </div>
    </div>
    
    <!-- Results Counter -->
    <div id="results-counter" class="results-counter" style="display: none;"></div>
    
  <div id="results"></div>
  
  <div id="preview-block">
    <span class="close-parent close">X</span>
    <div class="preview-content">
      <div class="preview-media"><img /></div>
      <div class="preview-details">
        <p class="preview-source">Provided by <a class="preview-photographer" href="" target="_blank"></a> on <a class="preview-source-website" target="_blank"></a><span class="preview-meta"></span> · <a class="preview-full-page" href="" target="_blank">Open source ↗</a></p>
        <button type="button" class="copy-credit" title="Copy credit" aria-label="Copy credit">⧉</button>
      </div>
    </div>
  </div>
  <div id="hover-preview" role="tooltip"><img alt=""><p></p></div>

  
    <div id="powered-by-partners">
      <div>
        <a href="https://www.unsplash.com">
          <img src="images/unsplash-logo.jpeg" />
        </a>
        <a title="Unsplash License" target="_blank" href="https://www.unsplash.com/license">License</a>
      </div>
      <div>
        <a href="https://www.pexels.com">
          <img src="https://images.pexels.com/lib/api/pexels-white.png" />
        </a>
        <a title="Pexels License" target="_blank" href="https://www.pexels.com/license">License</a>
      </div>
      <div>
        <a href="https://www.pixabay.com">
          <img style="filter:invert(1);" src="images/pixabay-logo.png" />
        </a>
        <a title="Pixabay License" target="_blank" href="https://pixabay.com/service/license-summary/">License</a>
      </div>
      <div>
        <a href="https://openverse.org"><img src="images/openverse-mark.svg" alt="Openverse" /></a>
        <a title="Openverse licences" target="_blank" href="https://wordpress.github.io/openverse-api/">Licences</a>
      </div>
      <div>
        <a href="https://commons.wikimedia.org"><img src="images/wikimedia-commons-mark.svg" alt="Wikimedia Commons" /></a>
        <a title="Wikimedia Commons licensing" target="_blank" href="https://commons.wikimedia.org/wiki/Commons:Reusing_content_outside_Wikimedia">Licences</a>
      </div>
    </div>
    
  </div>
  <p class="text-sm">Photos provided by <a href="https://www.pexels.com">Pexels</a>, <a href="https://www.unsplash.com">Unsplash</a>, <a href="https://www.pixabay.com">Pixabay</a>, <a href="https://openverse.org">Openverse</a>, and <a href="https://commons.wikimedia.org">Wikimedia Commons</a>.</p>

  <div class="container-fluid">
    <div class="row"><br>
      <p class="text-sm">Made by <a href='https://www.hardcode-studios.com' target="_blank">HARDCODE STUDIOS</a></p>
    </div>
  </div>

</body>

</html>
