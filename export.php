<?php
// Use the error_reporting() function to set the error reporting level
error_reporting(E_ALL);

// Define the Item class
class Item
{
    public $ID;
    public $Amount;
}

// Check if the basket element exists in the $_POST array and sanitize it
if (!empty($_POST["basket"]))
{
    // Create a new DOMDocument object
    $xmlDoc = new DOMDocument();

    // Disable external entity loading to prevent XXE attacks
    if (defined('LIBXML_DTDLOAD')) {
        libxml_disable_entity_loader(true);
        $xmlDoc->loadXML($_POST["basket"], LIBXML_DTDLOAD | LIBXML_NONET); // Disable XXE processing completely
    } else {
        libxml_disable_entity_loader(true);
        $xmlDoc->loadXML($_POST["basket"]);
    }

    // Check if the <shop> element exists and has attributes
    $shopElement = $xmlDoc->getElementsByTagName("shop")->item(0);
    if ($shopElement && $shopElement->hasAttributes()) {
        // Use an array to store the items
        $items = [];

        // Use a foreach loop to iterate over the <item> elements in the XML document
        foreach ($xmlDoc->getElementsByTagName("item") as $xn) {
            // Create a new Item object and set its properties
            $item = new Item();

            // Sanitize and validate the 'amount' property
            $amount = intval(filter_var($xn->getElementsByTagName("amount")->item(0)->nodeValue, FILTER_SANITIZE_NUMBER_INT));
            $item->Amount = $amount;

            // Sanitize and validate the 'productid' property
            $productID = filter_var($xn->getElementsByTagName("productid")->item(0)->nodeValue, FILTER_SANITIZE_STRING);
            $item->ID = $productID;

            // Add the item to the array
            $items[] = $item;
        }

        // Use a foreach loop to build the query string for the URL
        $query = '';
        foreach ($items as $item) {
            $query .= "," . urlencode($item->ID) . ":" . urlencode($item->Amount);
        }
        $query = ltrim($query, ',');

        // Redirect the user to the storefront URL with the query string
        $shopBase = "https://your-store-domain.com/"; // replace with your storefront domain
        $url = rtrim($shopBase, "/") . "/cart/" . $query . "?storefront=true";
        
        
        header("Location: " . $url);
        exit;
    } else {
        // If the 'shop' element is missing or has no attributes, print an error message and exit
        echo 'Invalid XML format - Missing or invalid <shop> element or attributes';
        exit;
    }
} else {
    // If the basket element does not exist, print an error message and exit
    echo 'No orders received';
    exit;
}