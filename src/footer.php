<footer>
    <p>&copy;
        <?php echo date('Y'); ?> Simple PHP Weather App. All rights reserved.
    </p>
    <div class="delete-container">
        <form action="index.php" method="POST"
            onsubmit="return confirm('Are you sure you want to delete ALL data? This cannot be undone.');">
            <input type="hidden" name="action" value="delete_all">
            <button type="submit" class="delete-btn">Delete All Data</button>
        </form>
    </div>
</footer>
</body>

</html>