(function () {
  'use strict';

  var headerNode = document.querySelector('[data-buyer-id]');
  var buyerId = headerNode && headerNode.dataset.buyerId ? headerNode.dataset.buyerId : '0';
  var storageKey = 'techhubBuyerCartV1_u' + buyerId;
  var status = document.getElementById('cart-action-status') || document.getElementById('product-action-status');
  var catalogNode = document.getElementById('cart-product-catalog');
  var catalog = {};
  var catalogError = '';
  var checkoutMessage = 'Checkout is not available yet. Your cart is saved, and you can continue browsing.';

  function showStatus(message) {
    if (!status) {
      return;
    }
    status.textContent = message;
    status.classList.add('is-visible');
  }

  if (catalogNode) {
    try {
      catalog = JSON.parse(catalogNode.textContent);
    } catch (error) {
      catalogError = 'Product information could not be loaded. Please reload this page.';
    }
  }

  function readCart() {
    var saved = window.localStorage.getItem(storageKey);
    if (saved === null) {
      return {};
    }

    var parsed = JSON.parse(saved);
    if (!parsed || Array.isArray(parsed) || typeof parsed !== 'object') {
      throw new Error('The saved cart data is invalid.');
    }

    var cart = {};
    Object.keys(parsed).forEach(function (id) {
      var quantity = parsed[id];
      if (/^[a-z0-9-]+$/.test(id) && Number.isSafeInteger(quantity) && quantity > 0) {
        cart[id] = quantity;
      }
    });
    return cart;
  }

  function saveCart(cart) {
    window.localStorage.setItem(storageKey, JSON.stringify(cart));
    updateCartCount(cart);
  }

  function updateCartCount(cart) {
    var count = Object.keys(cart).reduce(function (total, id) {
      return total + cart[id];
    }, 0);

    document.querySelectorAll('[data-cart-count]').forEach(function (badge) {
      badge.textContent = String(count);
      badge.setAttribute('aria-label', count + (count === 1 ? ' item' : ' items'));
    });
  }

  function makeElement(tag, className, text) {
    var element = document.createElement(tag);
    if (className) {
      element.className = className;
    }
    if (text !== undefined) {
      element.textContent = text;
    }
    return element;
  }

  function renderCart() {
    var container = document.getElementById('cart-items');
    if (!container) {
      return;
    }

    if (catalogError) {
      container.replaceChildren(makeElement('p', 'cart-empty', catalogError));
      return;
    }

    var cart;
    try {
      cart = readCart();
      updateCartCount(cart);
    } catch (error) {
      showStatus('Your saved cart could not be read. Please check your browser storage settings and reload.');
      container.replaceChildren(makeElement('p', 'cart-empty', 'Your saved cart is temporarily unavailable.'));
      return;
    }

    container.replaceChildren();
    var ids = Object.keys(cart).filter(function (id) {
      return Object.prototype.hasOwnProperty.call(catalog, id);
    });
    var subtotal = 0;

    if (ids.length === 0) {
      var empty = makeElement('div', 'cart-empty');
      empty.appendChild(makeElement('p', '', 'Your cart is empty.'));
      var browse = makeElement('a', '', 'Browse products');
      browse.href = container.dataset.browseUrl;
      empty.appendChild(browse);
      container.appendChild(empty);
      var checkoutButton = document.querySelector('[data-checkout]');
      if (checkoutButton) {
        checkoutButton.disabled = true;
      }
      updateCartSummary(0);
      return;
    }

    var checkout = document.querySelector('[data-checkout]');
    if (checkout) {
      checkout.disabled = false;
    }

    ids.forEach(function (id) {
      var product = catalog[id];
      var quantity = cart[id];
      var lineTotal = product.price * quantity;
      subtotal += lineTotal;

      var item = makeElement('article', 'cart-item');
      item.dataset.cartItem = id;
      var imageContainer = makeElement('div', 'cart-img');
      var image = makeElement('img');
      image.src = product.image;
      image.alt = product.name;
      imageContainer.appendChild(image);
      item.appendChild(imageContainer);

      var info = makeElement('div', 'cart-info');
      var productLink = makeElement('a');
      productLink.href = product.detailsUrl;
      var name = makeElement('strong', '', product.name);
      productLink.appendChild(name);
      info.appendChild(productLink);
      info.appendChild(makeElement('p', '', '₱' + Number(product.price).toLocaleString('en-PH') + ' each'));
      var remove = makeElement('button', 'remove-link', 'Remove item');
      remove.type = 'button';
      remove.dataset.cartRemove = id;
      info.appendChild(remove);
      item.appendChild(info);

      var quantityControl = makeElement('div', 'qty-control');
      var decrease = makeElement('button', '', '−');
      decrease.type = 'button';
      decrease.setAttribute('aria-label', 'Decrease ' + product.name + ' quantity');
      decrease.dataset.cartQuantity = 'decrease';
      decrease.dataset.productId = id;
      var quantityLabel = makeElement('span', '', String(quantity));
      quantityLabel.setAttribute('aria-live', 'polite');
      var increase = makeElement('button', '', '+');
      increase.type = 'button';
      increase.setAttribute('aria-label', 'Increase ' + product.name + ' quantity');
      increase.dataset.cartQuantity = 'increase';
      increase.dataset.productId = id;
      quantityControl.appendChild(decrease);
      quantityControl.appendChild(quantityLabel);
      quantityControl.appendChild(increase);
      item.appendChild(quantityControl);
      item.appendChild(makeElement('div', 'cart-line-total', '₱' + lineTotal.toLocaleString('en-PH')));
      container.appendChild(item);
    });

    updateCartSummary(subtotal);
  }

  function updateCartSummary(subtotal) {
    var amount = document.getElementById('cart-subtotal');
    if (amount) {
      amount.textContent = '₱' + subtotal.toLocaleString('en-PH');
    }
    var checkoutAmount = document.getElementById('checkout-subtotal');
    if (checkoutAmount) {
      checkoutAmount.textContent = '₱' + subtotal.toLocaleString('en-PH');
    }
  }

  document.addEventListener('click', function (event) {
    var addButton = event.target.closest('[data-cart-add]');
    if (addButton) {
      event.preventDefault();
      if (catalogError) {
        showStatus(catalogError);
        return;
      }
      var id = addButton.dataset.productId;
      var product = catalog[id];
      if (!product) {
        product = {
          name: addButton.dataset.productName,
          price: Number(addButton.dataset.productPrice),
          image: addButton.dataset.productImage
        };
      }
      if (!id || !product || !Number.isFinite(Number(product.price)) || Number(product.price) < 0) {
        showStatus('This product could not be added to your cart. Please reload and try again.');
        return;
      }
      var quantitySelector = addButton.dataset.quantitySelector;
      var quantityNode = quantitySelector ? document.querySelector(quantitySelector) : null;
      var quantityToAdd = quantityNode ? Number(quantityNode.textContent) : 1;
      if (!Number.isSafeInteger(quantityToAdd) || quantityToAdd < 1) {
        showStatus('Choose a valid quantity before adding this item.');
        return;
      }
      try {
        var currentCart = readCart();
        currentCart[id] = (currentCart[id] || 0) + quantityToAdd;
        saveCart(currentCart);
        showStatus(product.name + ' added to your cart.');
      } catch (error) {
        showStatus('Your item could not be saved. Please check your browser storage settings and try again.');
      }
      return;
    }

    var removeButton = event.target.closest('[data-cart-remove]');
    var quantityButton = event.target.closest('[data-cart-quantity]');
    var checkoutButton = event.target.closest('[data-checkout]');

    if (removeButton) {
      try {
        var removeCart = readCart();
        delete removeCart[removeButton.dataset.cartRemove];
        saveCart(removeCart);
        showStatus('Item removed from your cart.');
        renderCart();
      } catch (error) {
        showStatus('The item could not be removed. Please check your browser storage settings and try again.');
      }
      return;
    }

    if (quantityButton) {
      try {
        var quantityCart = readCart();
        var productId = quantityButton.dataset.productId;
        var nextQuantity = (quantityCart[productId] || 1) + (quantityButton.dataset.cartQuantity === 'increase' ? 1 : -1);
        if (nextQuantity < 1) {
          return;
        }
        quantityCart[productId] = nextQuantity;
        saveCart(quantityCart);
        renderCart();
      } catch (error) {
        showStatus('The quantity could not be updated. Please check your browser storage settings and try again.');
      }
      return;
    }

    if (checkoutButton) {
      event.preventDefault();
      var checkoutUrl = checkoutButton.dataset.checkoutUrl;
      if (checkoutUrl) {
        window.location.href = checkoutUrl;
      } else {
        showStatus(checkoutMessage);
      }
    }
  });

  if (catalogNode && document.getElementById('cart-items')) {
    renderCart();
  } else {
    try {
      updateCartCount(readCart());
    } catch (error) {
      showStatus('Your saved cart could not be read. Please check your browser storage settings and reload.');
    }
  }

  window.addEventListener('storage', function (event) {
    if (event.key === storageKey) {
      renderCart();
    }
  });
}());
