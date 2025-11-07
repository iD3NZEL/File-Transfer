// Handle fullscreen functionality
$(document).ready(function(){
    var isFullScreen = false;
    
    // Hide the exit button initially
    $('#full-view-exit').hide();
    
    function enterFullScreen() {
        var elem = document.documentElement;
        if (elem.requestFullscreen) {
            elem.requestFullscreen();
        } else if (elem.webkitRequestFullscreen) {
            elem.webkitRequestFullscreen();
        } else if (elem.msRequestFullscreen) {
            elem.msRequestFullscreen();
        }
        isFullScreen = true;
        $('#full-view').hide();
        $('#full-view-exit').show();
    }

    function exitFullScreen() {
        if (document.exitFullscreen) {
            document.exitFullscreen();
        } else if (document.webkitExitFullscreen) {
            document.webkitExitFullscreen();
        } else if (document.msExitFullscreen) {
            document.msExitFullscreen();
        }
        isFullScreen = false;
        $('#full-view').show();
        $('#full-view-exit').hide();
    }

    // Handle fullscreen button clicks
    $('#full-view').click(function(e){
        e.preventDefault();
        e.stopPropagation();
        enterFullScreen();
    });

    $('#full-view-exit').click(function(e){
        e.preventDefault();
        e.stopPropagation();
        exitFullScreen();
    });

    // Handle sidebar toggle without affecting fullscreen
    $('#sidebarToggle').click(function(e){
        e.preventDefault();
        e.stopPropagation();
        $('body').toggleClass('sidebar-collapsed');
    });

    // Listen for fullscreen change events
    document.addEventListener('fullscreenchange', function() {
        if (!document.fullscreenElement) {
            isFullScreen = false;
            $('#full-view').show();
            $('#full-view-exit').hide();
        }
    });

    // Handle browser-specific fullscreen events
    document.addEventListener('webkitfullscreenchange', function() {
        if (!document.webkitFullscreenElement) {
            isFullScreen = false;
            $('#full-view').show();
            $('#full-view-exit').hide();
        }
    });

    document.addEventListener('mozfullscreenchange', function() {
        if (!document.mozFullScreenElement) {
            isFullScreen = false;
            $('#full-view').show();
            $('#full-view-exit').hide();
        }
    });

    document.addEventListener('MSFullscreenChange', function() {
        if (!document.msFullscreenElement) {
            isFullScreen = false;
            $('#full-view').show();
            $('#full-view-exit').hide();
        }
    });
});