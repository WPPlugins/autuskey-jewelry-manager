jQuery(document).ready(function($) {
    'use strict';
    
    // Prevent multiple initializations
    if (window.autuskeyJewelryManagerInitialized) {
        return;
    }
    window.autuskeyJewelryManagerInitialized = true;

    // Tab functionality
    function initJewelryTabs() {
        // Prevent multiple initializations
        if ($('.jewelry-tabs-wrapper').hasClass('tabs-initialized')) {
            return;
        }
        
        $('.jewelry-tabs-wrapper').addClass('tabs-initialized');
        
        // Handle tab clicks
        $('.jewelry-tab-link').off('click.jewelryTabs').on('click.jewelryTabs', function(e) {
            e.preventDefault();
            
            var targetTab = $(this).data('tab');
            var tabsWrapper = $(this).closest('.jewelry-tabs-wrapper');
            
            // Remove active class from all tabs and panels
            tabsWrapper.find('.jewelry-tab-link').removeClass('active');
            tabsWrapper.find('.jewelry-tab-panel').removeClass('active');
            
            // Add active class to clicked tab and corresponding panel
            $(this).addClass('active');
            tabsWrapper.find('#jewelry-tab-' + targetTab).addClass('active');
            
            // Store active tab in localStorage for persistence
            localStorage.setItem('jewelry_active_tab', targetTab);
            
            // Reinitialize purity options when metal tab is activated
            if (targetTab === 'metal') {
                setTimeout(initializePurityOptions, 50);
            }
        });
        
        // Restore active tab from localStorage
        var activeTab = localStorage.getItem('jewelry_active_tab');
        if (activeTab) {
            var tabLink = $('.jewelry-tab-link[data-tab="' + activeTab + '"]');
            if (tabLink.length) {
                tabLink.trigger('click.jewelryTabs');
            }
        }
    }

    // Master jewelry product checkbox toggle
    function toggleJewelryFields() {
        var isJewelryProduct = $('#_is_jewelry_product').is(':checked');
        var container = $('#jewelry-fields-container');
        
        if (isJewelryProduct) {
            container.slideDown(300, function() {
                // Initialize tabs after container is shown
                initJewelryTabs();
                // Initialize purity options after container is visible
                setTimeout(initializePurityOptions, 100);
            });
        } else {
            container.slideUp(300);
        }
    }

    // Handle master checkbox change
    $('#_is_jewelry_product').off('change.jewelryToggle').on('change.jewelryToggle', toggleJewelryFields);

    // Initialize on page load
    toggleJewelryFields();

    // Initialize tabs if container is already visible
    if ($('#jewelry-fields-container').is(':visible')) {
        initJewelryTabs();
    }

    // Purity options handling
    var purityOptions = typeof autuskey_jlm_admin !== 'undefined' ? autuskey_jlm_admin.purity_options : {};
    
    // Update purity options when metal type changes
    $('#_jewelry_metal_type').off('change.purityOptions').on('change.purityOptions', function() {
        var selectedMetal = $(this).val();
        var puritySelect = $('#_jewelry_purity');
        
        // Store the currently selected purity value before clearing options
        var currentPurityValue = puritySelect.val();
        
        // Clear existing options except the first one
        puritySelect.find('option:not(:first)').remove();
        
        // Add new options if available
        if (selectedMetal && purityOptions[selectedMetal]) {
            $.each(purityOptions[selectedMetal], function(index, purity) {
                var option = '<option value="' + purity + '">' + purity + '</option>';
                puritySelect.append(option);
            });
            
            // Restore the previously selected value if it exists in the new options
            if (currentPurityValue && puritySelect.find('option[value="' + currentPurityValue + '"]').length > 0) {
                puritySelect.val(currentPurityValue);
            }
        }
    });

    // Initialize purity options on page load
    function initializePurityOptions() {
        var metalType = $('#_jewelry_metal_type').val();
        var savedPurity = $('#_jewelry_purity').data('saved-value') || $('#_jewelry_purity').val();
        
        if (metalType) {
            // First populate the purity options based on metal type
            var puritySelect = $('#_jewelry_purity');
            puritySelect.find('option:not(:first)').remove();
            
            if (purityOptions[metalType]) {
                $.each(purityOptions[metalType], function(index, purity) {
                    var option = '<option value="' + purity + '">' + purity + '</option>';
                    puritySelect.append(option);
                });
            }
            
            // Then set the saved purity value
            if (savedPurity && puritySelect.find('option[value="' + savedPurity + '"]').length > 0) {
                puritySelect.val(savedPurity);
                // Debug: Log when purity is restored
                console.log('Jewelry Manager: Restored purity value:', savedPurity, 'for metal type:', metalType);
            }
        }
    }
    
    // Call initialization after tabs are ready
    function initializeFieldsAfterTabs() {
        initializePurityOptions();
        
        // Re-initialize when tabs become visible
        if ($('#jewelry-fields-container').is(':visible')) {
            setTimeout(initializePurityOptions, 200);
        }
    }
    
    // Call initialization
    initializeFieldsAfterTabs();

    // Weight calculation
    function calculateNetWeight() {
        var grossWeight = parseFloat($('#_jewelry_gross_weight').val()) || 0;
        var stoneWeight = parseFloat($('#_jewelry_stone_weight').val()) || 0;
        var netWeight = Math.max(0, grossWeight - stoneWeight);
        
        $('#_jewelry_net_weight').val(netWeight.toFixed(2));
    }

    // Calculate net weight when gross or stone weight changes
    $('#_jewelry_gross_weight, #_jewelry_stone_weight').off('input.weightCalc').on('input.weightCalc', calculateNetWeight);

    // Stone fields toggle
    $('#_jewelry_has_stone').off('change.stoneToggle').on('change.stoneToggle', function() {
        var stoneFields = $('#_jewelry_stone_type').closest('p');
        if ($(this).is(':checked')) {
            stoneFields.show();
        } else {
            stoneFields.hide();
            $('#_jewelry_stone_type').val('');
        }
    }).trigger('change.stoneToggle');

    // Certificate upload functionality
    var frame;
    
    $('#upload_certificate_button').off('click.certificateUpload').on('click.certificateUpload', function(e) {
        e.preventDefault();
        
        // If the media frame already exists, reopen it
        if (frame) {
            frame.open();
            return;
        }
        
        // Create the media frame
        frame = wp.media({
            title: autuskey_jlm_admin.upload_title,
            button: {
                text: autuskey_jlm_admin.upload_button
            },
            multiple: false,
            library: {
                type: ['image', 'application/pdf']
            }
        });
        
        // When an image is selected, run a callback
        frame.on('select', function() {
            var attachment = frame.state().get('selection').first().toJSON();
            $('#_jewelry_certificate').val(attachment.id);
            $('#certificate_filename').html('<strong>' + attachment.filename + '</strong> <a href="#" id="remove_certificate">Remove</a>');
        });
        
        // Open the modal
        frame.open();
    });

    // Remove certificate
    $(document).off('click.certificateRemove', '#remove_certificate').on('click.certificateRemove', '#remove_certificate', function(e) {
        e.preventDefault();
        $('#_jewelry_certificate').val('');
        $('#certificate_filename').html('');
    });

    // Show existing certificate on page load
    if ($('#_jewelry_certificate').val() && typeof autuskey_jlm_admin !== 'undefined' && autuskey_jlm_admin.nonce) {
        var certificateId = $('#_jewelry_certificate').val();
        $.post(ajaxurl, {
            action: 'autuskey_jlm_get_attachment_filename',
            attachment_id: certificateId,
            _wpnonce: autuskey_jlm_admin.nonce
        }, function(response) {
            if (response.success) {
                $('#certificate_filename').html('<strong>' + response.data + '</strong> <a href="#" id="remove_certificate">Remove</a>');
            }
        }).fail(function() {
            // Fallback: just show that there's a certificate without the filename
            $('#certificate_filename').html('<em>' + 'Certificate uploaded' + '</em> <a href="#" id="remove_certificate">Remove</a>');
        });
    }

    // Making charge preview
    function updateMakingChargePreview() {
        var basePrice = parseFloat($('#_regular_price').val()) || 0;
        var chargeType = $('#_jewelry_making_charge_type').val();
        var chargeValue = parseFloat($('#_jewelry_making_charge_value').val()) || 0;
        
        if (basePrice > 0 && chargeValue > 0) {
            var makingCharge = 0;
            if (chargeType === 'percentage') {
                makingCharge = (basePrice * chargeValue) / 100;
            } else {
                makingCharge = chargeValue;
            }
            
            var totalPrice = basePrice + makingCharge;
            
            // Show preview (you can enhance this as needed)
            console.log('Base Price: ' + basePrice + ', Making Charge: ' + makingCharge + ', Total: ' + totalPrice);
        }
    }

    $('#_regular_price, #_jewelry_making_charge_type, #_jewelry_making_charge_value').off('input.makingCharge change.makingCharge').on('input.makingCharge change.makingCharge', updateMakingChargePreview);

    // Field validation and tab error indication
    function validateJewelryFields() {
        var hasErrors = false;
        var tabsWithErrors = [];
        
        // Remove existing error indicators
        $('.jewelry-tab-link').removeClass('has-error');
        
        // Check required fields in each tab
        var fieldValidations = {
            'metal': ['#_jewelry_metal_type', '#_jewelry_purity'],
            'weight': ['#_jewelry_gross_weight'],
            'making': ['#_jewelry_making_charge_type', '#_jewelry_making_charge_value'],
            'stone': [], // Stone fields are optional unless "Has Stone" is checked
            'certification': [] // Certification fields are optional unless "Is Certified" is checked
        };
        
        // Special validation for stone fields
        if ($('#_jewelry_has_stone').is(':checked')) {
            fieldValidations.stone.push('#_jewelry_stone_type');
        }
        
        // Special validation for certification fields
        if ($('#_jewelry_is_certified').is(':checked')) {
            fieldValidations.certification.push('#_jewelry_certificate');
        }
        
        // Validate each tab's fields
        $.each(fieldValidations, function(tab, fields) {
            var tabHasError = false;
            
            $.each(fields, function(index, field) {
                var $field = $(field);
                if ($field.length && !$field.val().trim()) {
                    tabHasError = true;
                    hasErrors = true;
                }
            });
            
            if (tabHasError) {
                tabsWithErrors.push(tab);
                $('.jewelry-tab-link[data-tab="' + tab + '"]').addClass('has-error');
            }
        });
        
        return {
            hasErrors: hasErrors,
            tabsWithErrors: tabsWithErrors
        };
    }
    
    // Validate fields when they change
    function bindFieldValidation() {
        var fieldsToValidate = [
            '#_jewelry_metal_type', '#_jewelry_purity', '#_jewelry_gross_weight',
            '#_jewelry_making_charge_type', '#_jewelry_making_charge_value',
            '#_jewelry_has_stone', '#_jewelry_stone_type',
            '#_jewelry_is_certified', '#_jewelry_certificate'
        ];
        
        $(fieldsToValidate.join(', ')).off('change.validation input.validation').on('change.validation input.validation', function() {
            setTimeout(validateJewelryFields, 100); // Small delay to ensure value is updated
        });
    }
    
    // Initialize field validation
    bindFieldValidation();

    // Keyboard navigation for tabs
    $('.jewelry-tab-link').off('keydown.jewelryTabs').on('keydown.jewelryTabs', function(e) {
        var $this = $(this);
        var $tabs = $('.jewelry-tab-link');
        var currentIndex = $tabs.index($this);
        var targetIndex;
        
        switch(e.which) {
            case 37: // Left arrow
                e.preventDefault();
                targetIndex = currentIndex > 0 ? currentIndex - 1 : $tabs.length - 1;
                $tabs.eq(targetIndex).focus().trigger('click.jewelryTabs');
                break;
            case 39: // Right arrow
                e.preventDefault();
                targetIndex = currentIndex < $tabs.length - 1 ? currentIndex + 1 : 0;
                $tabs.eq(targetIndex).focus().trigger('click.jewelryTabs');
                break;
            case 13: // Enter
            case 32: // Space
                e.preventDefault();
                $this.trigger('click.jewelryTabs');
                break;
        }
    });
    
    // Add ARIA attributes for accessibility
    function enhanceAccessibility() {
        $('.jewelry-tab-link').each(function() {
            var $this = $(this);
            var tabId = $this.attr('href');
            
            $this.attr({
                'role': 'tab',
                'aria-controls': tabId.substring(1),
                'aria-selected': $this.hasClass('active') ? 'true' : 'false',
                'tabindex': $this.hasClass('active') ? '0' : '-1'
            });
        });
        
        $('.jewelry-tabs-nav').attr('role', 'tablist');
        
        $('.jewelry-tab-panel').each(function() {
            var $this = $(this);
            $this.attr({
                'role': 'tabpanel',
                'aria-hidden': $this.hasClass('active') ? 'false' : 'true'
            });
        });
    }
    
    // Update ARIA attributes when tabs change
    $(document).off('click.tabAria', '.jewelry-tab-link').on('click.tabAria', '.jewelry-tab-link', function() {
        setTimeout(enhanceAccessibility, 50);
    });
    
    // Initialize accessibility features
    setTimeout(enhanceAccessibility, 100);
});
