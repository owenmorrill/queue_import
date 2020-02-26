Queue Import

The idea behind this method of importing content is flexibility and the ability to update/re-import dfiferent entities. It's another way to get data from anywhere is by using this combination of Drupal 8 (and eventually Drupal 9)'s Queue API along with drush commands. 

<h2>The Content Import Module</h2>
You'll want to start with a regular, old Drupal 8 module. Add a src directory and add yourself a directory for drush commands and another for your queue workers. Check out this article if you need a better idea of how queue workers are created:


Create a drush command that very simply queries your external database/source and returns the data/fields you need for that specific record. We'll explain this a little bit more as we go along.

For each record that's returned, you want to add it to the specific queue. For example, if you're importing articles, you could name it "article_queue_processor". This part is fairly simple--you're getting an array or an object of all the data you need from the legacy data source. At this point, the more data, the merrier. We'll do the data reduction (more like data abandonment, depending on what you need, but still) part during the entity creation process.

Let's make it really easy and assume that your article content type only has four fields:

<ul>
  <li>Title</li>
  <li>Body</li>
  <li>Image</li>
  <li>Tags (term reference field)</li>
</ul>
At this point, we need to build a queue worker--this is what will process your queued data into the nodes, terms, media, or "entities" along with any other magic you want to put in there.

Creating entities is Drupal 8 seems daunting. Until you realize that this is how you create an entity in Drupal 8:

<code>$node = Node::create([ 'title' => $data['title'] ]); $node->save();</code>
That's it. I mean, you have to add all the required fields, but at the moment none of our other fields are required. Bask in the simplicity of example cases that will never be that simple in an actual project--but for right now, that's it.

So at it's most basic, you could fly through these imports incredibly easily. Head on over to the terminal and run something like this.

<code>$ drush import articles</code>
Once that thing finishes running, you'll have queued up the articles you wanted to import based on the query you made to your legacy data source.

<code> $ drush queue-run article_queue_processor -v</code>
This is what will make that call to your queueworker to actually process the legacy source data fields into nodes, terms, etc.

I think I could make this into a huge tutorial, but really the rest of it depends entirely on the following:

<ol>
  <li>Legacy data source</li>
  <li>Content type complexity in Drupal 8</li>
  <li>Media setup on your environment</li>
  <li>And stakeholders, holy crap, stakeholders are a huge part of this (this should be number 1 on this list, honestly)</li>
</ol>
<h2>Update the Imported Content?</h2>
Alright, so this part requires a bit of strategy and thinking ahead. When you're importing content, import some kind of unique identifier along with your entity creation. Eventually, this field could be completely removed along with its data--but for the import, it will be crucially important.

For example, let's say that there's something similar to a node id in your legacy data--we'll call it "legacy_id" and add that as a text field on articles. Now we need to add that info all the way from the queued data to the node creation piece in the queue processor.

<code>$node->field_legacy_id = $data['post_id'];</code>
Now we can actually query against that unique identifier back and forth from the legacy data source to the Drupal 8 database.

This means that we can check to see if there's already an existing node with that specific legacy_id--if there is, we can load that node instead of creating a new one and bam! All the fields will update and the node will be saved and you'll have easily and quickly updated the imported nodes.

This is especially useful if the deadline for going live with the new site gets pushed back and you need to re-import the data along with any changes that might have been made to the legacy database. Handy, right? Not that that sort of thing happens. But you know, preparedness is always good.

So how do you check to see if the node already exists and needs to be updated?

<code>$query = \Drupal::entityQuery('node')->condition('field_legacy_id', $articleid);
$nids = $query->execute();
$nid = reset($nids);
if (!empty($nid) && is_numeric($nid) {
  $node = Node::load($nid);
}
else {
  $node = '';
}</code>
Then you'd check to see if the $node is an object or not--if it isn't, continue creating a node as usual. If there is a node, simply skip over the creation and use the loaded node from the check.

<h2>Adding Taxonomy Terms</h2>
This piece is also easier than you would expect. Let's say that the legacy data has a field for tags called "tags" and you want that to import as a taxonomy term reference field that uses those very same tags.

Well, first you need those tags. Query the legacy database for all the tags and send that to a queue called "terms_queue_processor" and just lob all the data you can in there because queuing is cheap.

$term = Term::create(['name' => $data['tag_title']]); $term->save();
Alright, so you run that queue processor and you have all 50 tags that are now taxonomy terms with their own taxonomy term ids.

In your article_queue_processor's queue worker, you need to do a quick query to Drupal's db to figure out the record's associated term id based on the title of the tag.

<code>$term = \Drupal::database()->query('select entity_id from node__field_tag where name = $data['tag']")->fetchAll();</code>

If the record has multiple terms, just do a foreach and get a term id for each tag in the record.

<code>$node->field_tag = $term[0]['target_id'];</code>
Now you've got a node that's been imported/updated with the same tag that it had in the legacy site. Now for that all-important featured image that we need to pull in.

You don't want to duplicate tag creation just like you don't want to duplicate nodes. So you'll need to check against the current terms on the site to see if the term already exists. More than likely this will be looking for the name of the term within a specific vocabulary.

<code>$query = \Drupal::entityQuery('taxonomy_term');
$query->condition('vid', $vocab);
$query->condition('name', $term_name);
$prep_output = $query->execute();</code>
If the vocabulary has that term already, load that by its term id instead of creating a new term. When you set the term field on the node, all you need is the term id--if there are several terms, you can set them as an array and set that as the field value as well.

Importing an image
Now you've got something like this in your legacy data (it's already queuing, we just haven't used it yet, right?).

<code>$data['featured_image'] = "https://example.com/images/example.jpg";</code>
We'll add a controller that takes the URL of the image and saves it as an image in Drupal.

The code for this is a little too much for this article to cover--but it boils down to creating a file with the url of the image. Once you have that file, you can use it to create a media image entity and add any other fields and values that you need. Then you'll set the media id as the value for the node's main image field.

Now you have a media entity with a media entity id that you can assign to your article upon processing the create/update piece.

We'll assume that the controller you just created returns the media entity id--because we don't need the whole thing, just the id. Then we'd add this to the article creation in your queue worker.

<code>$node->main_image = $media_id;</code>
Something like that. It's as easy viewing the node to see if the fields have been created correctly.

<h2>Import a Test Case</h2>
It's a good idea to create a test case--as a drush command--that mimics the data you're planning to import. This way, you can quickly run tests even without a connection to the legacy data source.

For example, I'd start with queuing up items by running our "drush import article" command and then copying a single record (found in the queue table of the database) into a drush command.

It would look something like this:

<code>/**
 * @command import:test
 * @usage import:test
 *   Imports a single article.
 */
public function importTest() {
  $data = [
    'title' => 'Greatest Import Test Ever',
    'body' => 'This will probably be around 500 words because people are lazy.',
    'featured_image' => 'https://example.com/images/example.jpg';
    'tags' => 'cx500, cafe racer, refurbish, build',
    'post_id' => 1,
  ];  

  $queue_factory = \Drupal::service('queue');
  $queue = $queue_factory->get('node_queue_processor');
  $queue->createItem($data);

  // There is code that actually runs the queue, 
  // but just go to the terminal and run 
  // "drush queue-run node_queue_processor" for now.
}</code>
Now when you run the import command, you'll have queued up a single, repeatable test article. The same processor will be run using the article_queue_processor queue worker--so it will check to see if the node exists and will update if that's the case.

When you make changes to the import, the incoming data, or changes to fields and the like--now you'll have a way of making sure that the outcome is correct without running a whole import.
