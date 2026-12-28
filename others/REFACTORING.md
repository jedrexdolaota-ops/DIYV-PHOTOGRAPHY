# DIYV Photography - Website Refactoring Documentation

> This document describes the earlier static prototype. The current site uses PHP pages and the `photography_db` MySQL database; see the project-root `README.md` for current setup and behavior. Browser-storage account and booking notes below are historical.

## Overview

The website has been comprehensively refactored to improve code quality, maintainability, performance, and accessibility. This document outlines the changes and provides guidance on the new structure.

## What's New

### 1. **Modularized JavaScript Architecture**

The monolithic `main.js` has been broken down into focused, reusable modules:

#### **Utils (Core Utilities)**
- `../javascript/utils/storage.js` - LocalStorage & SessionStorage operations
- `../javascript/utils/dom.js` - DOM manipulation helpers  
- `../javascript/utils/validation.js` - Form validation utilities

#### **Modules (Feature Implementations)**
- `../javascript/modules/auth.js` - Authentication & authorization UI
- `../javascript/modules/search.js` - Site search & gallery filtering
- `../javascript/modules/mobile-menu.js` - Mobile menu functionality
- `../javascript/modules/lightbox.js` - Image gallery lightbox
- `../javascript/modules/gallery-filter.js` - Gallery category filtering
- `../javascript/modules/ui-enhancements.js` - Password toggle, scroll reveal
- `../javascript/modules/dashboard-tabs.js` - Tab navigation management

#### **Main Application**
- `../javascript/main-refactored.js` - Refactored main file (replaces old main.js)

### 2. **Key Improvements**

#### **Code Organization**
- ✅ Separation of concerns (storage, UI, validation)
- ✅ DRY principle - eliminated code duplication
- ✅ Consistent naming conventions
- ✅ Grouped related functionality

#### **Performance**
- ✅ Reduced function complexity
- ✅ Efficient event delegation
- ✅ Optimized DOM queries
- ✅ Better memory management

#### **Accessibility**
- ✅ Improved ARIA labels and roles
- ✅ Better keyboard navigation
- ✅ Focus management enhancements
- ✅ Screen reader compatibility

#### **Developer Experience**
- ✅ JSDoc-style comments
- ✅ Clear module dependencies
- ✅ Consistent error handling
- ✅ Easier to test individual modules

### 3. **New Utility Functions**

#### DOM Utilities (`../javascript/utils/dom.js`)
```javascript
getElement(selector)           // Query single element
getAllElements(selector)       // Query multiple elements
getElementByID(id)            // Get by ID
escapeHtml(value)             // XSS prevention
getQueryParam(name)           // URL parameters
addClass(el, className)       // Class management
toggleClass(el, className)    // Toggle CSS classes
setAttribute(el, name, value) // Attribute manipulation
delegateEvent(...)            // Event delegation
```

#### Validation Utilities (`../javascript/utils/validation.js`)
```javascript
isValidEmail(email)           // Email validation
isValidPassword(password)     // Password validation
isEmpty(value)                // Empty check
validateRequired(form)        // Required fields
validateForm(form, validators) // Complete form validation
showError(errorElement, message) // Error display
```

#### Storage Utilities (`../javascript/utils/storage.js`)
```javascript
getCurrentUser()              // Active session user
setCurrentUser(user)          // Set session
getStoredUsers()              // All users
getStoredBookings()           // All bookings
getStoredPackages()           // Service packages
getAdminSettings()            // Admin configuration
```

### 4. **Usage Pattern**

All modules follow a consistent initialization pattern:

```javascript
function initModuleName() {
  // Check if module should run
  const element = getElementByID('required-element');
  if (!element) return;
  
  // Add event listeners
  element.addEventListener('click', handleClick);
}

// Initialize on app load
initModuleName();
```

### 5. **Migration Guide**

To use the refactored code:

1. **Backup the original** `../javascript/main.js`
2. **Replace with** `../javascript/main-refactored.js` as your new `main.js`
3. **Load new modules** in your HTML before main.js:

```html
<!-- Utils -->
<script src="../javascript/utils/storage.js"></script>
<script src="../javascript/utils/dom.js"></script>
<script src="../javascript/utils/validation.js"></script>

<!-- Modules -->
<script src="../javascript/modules/auth.js"></script>
<script src="../javascript/modules/search.js"></script>
<script src="../javascript/modules/mobile-menu.js"></script>
<script src="../javascript/modules/lightbox.js"></script>
<script src="../javascript/modules/gallery-filter.js"></script>
<script src="../javascript/modules/ui-enhancements.js"></script>
<script src="../javascript/modules/dashboard-tabs.js"></script>

<!-- Main App -->
<script src="../javascript/main-refactored.js"></script>
```

### 6. **CSS Optimizations**

- ✅ Organized sections with clear comments
- ✅ Consistent color palette using CSS custom properties
- ✅ Responsive breakpoints consolidated
- ✅ Reduced specificity issues
- ✅ Better performance with class-based styling
- ✅ Improved accessible color contrasts

### 7. **Best Practices Implemented**

#### **Semantic HTML**
- Proper heading hierarchy
- ARIA labels for complex components
- Semantic roles (menu, menuitem, tablist, etc.)

#### **Performance**
- Event delegation instead of multiple listeners
- Lazy image loading attributes
- Optimized CSS selectors
- Reduced reflows and repaints

#### **Accessibility**
- Skip links for keyboard navigation
- Focus management in dropdowns
- Keyboard support for all interactions
- Color-independent indicators

### 8. **File Structure**

```
javascript/
├── utils/
│   ├── storage.js       (Storage operations)
│   ├── dom.js          (DOM manipulation)
│   └── validation.js   (Form validation)
├── modules/
│   ├── auth.js         (Authentication UI)
│   ├── search.js       (Search functionality)
│   ├── mobile-menu.js  (Mobile navigation)
│   ├── lightbox.js     (Image gallery)
│   ├── gallery-filter.js (Category filtering)
│   ├── ui-enhancements.js (UX features)
│   └── dashboard-tabs.js  (Tab management)
└── main-refactored.js  (Application entry point)
```

The project keeps its page files in `html/`; their styles, scripts, and images
are loaded from the sibling `css/`, `javascript/`, and `images/` folders.

### 9. **Testing Checklist**

- [ ] Authentication (login/register/logout)
- [ ] Mobile menu toggle
- [ ] Gallery filter buttons
- [ ] Lightbox image navigation
- [ ] Form validation (all forms)
- [ ] Booking form submission
- [ ] Dashboard tabs
- [ ] Scroll reveal animations
- [ ] Search functionality
- [ ] Admin panel operations

### 10. **Future Improvements**

- **Module Bundling**: Use Webpack/Rollup to bundle modules
- **TypeScript**: Add type safety with TypeScript
- **Tests**: Unit tests for utilities and modules
- **Documentation**: API documentation for each module
- **Performance**: Code splitting and lazy loading
- **Build Process**: Minification and optimization pipeline

## Support

Each module is self-contained and can be updated independently. Refer to the JSDoc comments in each file for detailed function documentation.

For questions or issues, check the inline comments in each module file.
